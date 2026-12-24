<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Sqlite;

use Closure;
use InvalidArgumentException;
use LogicException;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;
use TheVosCache\McpSuite\Common\Support\AtomicFile;
use Throwable;

/**
 * A tool's SQLite database (0600), opened only by the one process that owns the tool's data. A thin layer over PDO:
 * prepared statements, rows as arrays, a transaction helper, and the schema as numbered steps in code (a PHAR cannot
 * list migration files). The step a database reached is its `user_version`. Whole numbers, booleans (as 1 and 0)
 * and null are bound by their type, everything else as text: compare a decimal with `CAST(? AS REAL)`.
 */
final readonly class Database
{
    private function __construct(private PDO $pdo, public string $path) {}

    public static function open(string $path): self
    {
        if ($path === '' || str_starts_with($path, ':')) {
            throw new InvalidArgumentException("'{$path}' is not a file for a database.");
        }
        AtomicFile::ensureDirectory(dirname($path));
        if (! file_exists($path)) {
            // Made private before SQLite writes anything into it.
            $umask = umask(0077);
            try {
                touch($path);
            } finally {
                umask($umask);
            }
        }
        @chmod($path, 0600);
        $pdo = new PDO('sqlite:'.$path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA foreign_keys = ON');

        return new self($pdo, $path);
    }

    /**
     * Runs a statement; the number of rows it changed.
     *
     * @param  array<string|int, mixed>  $params
     */
    public function run(string $sql, array $params = []): int
    {
        return $this->execute($sql, $params)->rowCount();
    }

    /**
     * @param  array<string|int, mixed>  $params
     * @return list<array<string, mixed>>
     */
    public function rows(string $sql, array $params = []): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->execute($sql, $params)->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * @param  array<string|int, mixed>  $params
     * @return array<string, mixed>|null
     */
    public function row(string $sql, array $params = []): ?array
    {
        return $this->rows($sql, $params)[0] ?? null;
    }

    /**
     * The first column of the first row; null when there is no row.
     *
     * @param  array<string|int, mixed>  $params
     */
    public function value(string $sql, array $params = []): mixed
    {
        $row = $this->execute($sql, $params)->fetch(PDO::FETCH_NUM);

        return is_array($row) ? $row[0] : null;
    }

    /** The id SQLite gave the last inserted row. */
    public function lastId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Runs $work in one transaction: all of it, or nothing. Inside another transaction it is part of that one, so do not
     * catch its exception there: what it did before that would then still be kept.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function transaction(Closure $work): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $work();
        }
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $throwable) {
            try {
                $this->pdo->rollBack();
            } catch (PDOException) {
                // SQLite rolled back by itself already. PHP 8.3 does not see that, and would take every later transaction
                // for a nested one: beginning and ending one outside PDO's knowledge sets that right.
                if ($this->pdo->inTransaction()) {
                    $this->pdo->exec('BEGIN');
                    $this->pdo->rollBack();
                }
            }

            throw $throwable;
        }
    }

    /** The schema step this database reached. */
    public function step(): int
    {
        return (int) $this->value('PRAGMA user_version');
    }

    /**
     * Runs the schema steps after the one the database reached, each in its own transaction; how many ran. A step that
     * shipped never changes: a change is a new step. Foreign keys do not act during a step, so it can make a table anew
     * without losing the rows that point to it; they are checked before the step is kept.
     *
     * @param  array<int, list<string>>  $steps  step number (from 1, in order) => its statements
     *
     * @throws DatabaseTooNew when a newer version of the tool changed this database
     */
    public function migrate(array $steps): int
    {
        $latest = $steps === [] ? 0 : max(array_keys($steps));
        if ($this->pdo->inTransaction()) {
            throw new LogicException('Schema steps do not run inside a transaction.');
        }
        if ($steps !== [] && min(array_keys($steps)) < 1) {
            throw new InvalidArgumentException('Schema steps are numbered from 1.');
        }
        if ($this->step() > $latest) {
            throw new DatabaseTooNew("The database {$this->path} was made by a newer version (step {$this->step()}, this version knows {$latest}). Update the tool.");
        }
        ksort($steps);
        $ran = 0;
        foreach ($steps as $step => $statements) {
            if ($step <= $this->step()) {
                continue;
            }
            // Has no effect inside a transaction, so it is set around it.
            $this->pdo->exec('PRAGMA foreign_keys = OFF');
            try {
                $this->transaction(function () use ($statements, $step): void {
                    foreach ($statements as $statement) {
                        $this->pdo->exec($statement);
                    }
                    if ($this->row('PRAGMA foreign_key_check') !== null) {
                        throw new RuntimeException("Schema step {$step} leaves rows that point to nothing.");
                    }
                    $this->pdo->exec('PRAGMA user_version = '.$step);
                });
            } finally {
                $this->pdo->exec('PRAGMA foreign_keys = ON');
            }
            $ran++;
        }

        return $ran;
    }

    /**
     * @param  array<string|int, mixed>  $params
     */
    private function execute(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        foreach ($params as $name => $value) {
            // PDO's own execute($params) binds everything as text, and then 1 is not 1 in a comparison with an expression.
            [$value, $type] = match (true) {
                $value === null => [null, PDO::PARAM_NULL],
                is_bool($value) => [(int) $value, PDO::PARAM_INT],
                is_int($value) => [$value, PDO::PARAM_INT],
                default => [(string) $value, PDO::PARAM_STR],
            };
            $statement->bindValue(is_int($name) ? $name + 1 : $name, $value, $type);
        }
        $statement->execute();

        return $statement;
    }
}
