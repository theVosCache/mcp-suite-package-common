<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Sqlite\Database;
use TheVosCache\McpSuite\Common\Sqlite\DatabaseTooNew;

beforeEach(function () {
    $this->path = temporaryFolder().'/new/tool.sqlite';
    $this->db = Database::open($this->path);
    $this->steps = [
        1 => ['CREATE TABLE things (id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE)'],
        2 => ['ALTER TABLE things ADD COLUMN size INTEGER NOT NULL DEFAULT 0', 'CREATE INDEX things_by_size ON things (size)'],
    ];
});

it('makes a private file in a private folder', function () {
    $this->db->migrate($this->steps);
    clearstatcache();

    expect(fileperms($this->path) & 0777)->toBe(0600)
        ->and(fileperms(dirname($this->path)) & 0777)->toBe(0700)
        ->and(fileperms($this->path.'-wal') & 0077)->toBe(0);
});

it('runs statements and reads rows with their types', function () {
    $this->db->migrate($this->steps);
    $changed = $this->db->run('INSERT INTO things (name, size) VALUES (?, ?), (?, ?)', ['a', 1, 'b', 2]);

    expect($changed)->toBe(2)
        ->and($this->db->lastId())->toBe(2)
        ->and($this->db->rows('SELECT name, size FROM things ORDER BY id'))->toBe([['name' => 'a', 'size' => 1], ['name' => 'b', 'size' => 2]])
        ->and($this->db->row('SELECT size FROM things WHERE name = :name', ['name' => 'b']))->toBe(['size' => 2])
        ->and($this->db->row('SELECT size FROM things WHERE name = ?', ['c']))->toBeNull()
        ->and($this->db->value('SELECT COUNT(*) FROM things'))->toBe(2)
        ->and($this->db->value('SELECT size FROM things WHERE name = ?', ['c']))->toBeNull();
});

it('does all of a transaction or nothing', function () {
    $this->db->migrate($this->steps);
    $add = fn (string $name) => $this->db->run('INSERT INTO things (name) VALUES (?)', [$name]);

    $result = $this->db->transaction(function () use ($add) {
        $add('kept');

        return 'done';
    });
    expect(fn () => $this->db->transaction(function () use ($add) {
        $this->db->transaction(fn () => $add('lost'));
        $add('kept');
    }))->toThrow(PDOException::class);

    expect($result)->toBe('done')
        ->and(array_column($this->db->rows('SELECT name FROM things'), 'name'))->toBe(['kept']);
});

it('runs only the schema steps it did not reach', function () {
    expect($this->db->migrate([1 => $this->steps[1]]))->toBe(1)
        ->and($this->db->step())->toBe(1);
    $this->db->run('INSERT INTO things (name) VALUES (?)', ['old']);

    expect(Database::open($this->path)->migrate($this->steps))->toBe(1)
        ->and($this->db->step())->toBe(2)
        ->and($this->db->row('SELECT * FROM things'))->toBe(['id' => 1, 'name' => 'old', 'size' => 0])
        ->and($this->db->migrate($this->steps))->toBe(0);
});

it('leaves the database at the last whole step when one fails', function () {
    $steps = [1 => $this->steps[1], 2 => ['CREATE TABLE more (id INTEGER)', 'NOT SQL']];

    expect(fn () => $this->db->migrate($steps))->toThrow(PDOException::class)
        ->and($this->db->step())->toBe(1)
        ->and($this->db->value("SELECT COUNT(*) FROM sqlite_master WHERE name = 'more'"))->toBe(0);
});

it('leaves a database of a newer version alone', function () {
    $this->db->migrate($this->steps);

    expect(fn () => $this->db->migrate([1 => $this->steps[1]]))->toThrow(DatabaseTooNew::class, 'newer version')
        ->and($this->db->step())->toBe(2)
        ->and($this->db->rows('SELECT size FROM things'))->toBe([]);
});

it('finds booleans and numbers again', function () {
    $this->db->migrate([1 => ['CREATE TABLE typed (name TEXT, flag INTEGER NOT NULL, size REAL, free)']]);
    $this->db->run('INSERT INTO typed VALUES (:name, :flag, :size, :free)', ['name' => 'abc', 'flag' => false, 'size' => 1.5, 'free' => 7]);
    $this->db->run('INSERT INTO typed VALUES (?, ?, ?, ?)', ['de', true, null, null]);

    expect($this->db->rows('SELECT typeof(name) AS n, typeof(flag) AS f, typeof(size) AS s, typeof(free) AS x FROM typed'))->toBe([
        ['n' => 'text', 'f' => 'integer', 's' => 'real', 'x' => 'integer'],
        ['n' => 'text', 'f' => 'integer', 's' => 'null', 'x' => 'null'],
    ])
        ->and($this->db->value('SELECT name FROM typed WHERE flag = 0'))->toBe('abc')
        ->and($this->db->value('SELECT name FROM typed WHERE length(name) > ?', [2]))->toBe('abc')
        ->and($this->db->rows('SELECT flag FROM typed GROUP BY flag HAVING COUNT(*) < ?', [0]))->toBe([])
        ->and($this->db->value('SELECT 1 AS id, 2 AS id'))->toBe(1);
});

it('acts on foreign keys, but not during a schema step', function () {
    $tables = [
        'CREATE TABLE parents (id INTEGER PRIMARY KEY)',
        'CREATE TABLE children (parent INTEGER NOT NULL REFERENCES parents (id) ON DELETE CASCADE)',
    ];
    $this->db->migrate([1 => $tables]);
    $this->db->run('INSERT INTO parents VALUES (1)');
    $this->db->run('INSERT INTO children VALUES (1)');
    expect(fn () => $this->db->run('INSERT INTO children VALUES (2)'))->toThrow(PDOException::class);

    $anew = ['CREATE TABLE new (id INTEGER PRIMARY KEY, name TEXT)', 'INSERT INTO new (id) SELECT id FROM parents', 'DROP TABLE parents', 'ALTER TABLE new RENAME TO parents'];
    $this->db->migrate([1 => $tables, 2 => $anew]);
    expect($this->db->value('SELECT COUNT(*) FROM children'))->toBe(1)
        ->and(fn () => $this->db->migrate([1 => $tables, 2 => $anew, 3 => ['DELETE FROM parents']]))->toThrow(RuntimeException::class, 'point to nothing')
        ->and($this->db->step())->toBe(2)
        ->and($this->db->value('SELECT COUNT(*) FROM parents'))->toBe(1);

    $this->db->run('DELETE FROM parents');
    expect($this->db->value('SELECT COUNT(*) FROM children'))->toBe(0);
});

it('gives the real error when SQLite rolled back by itself', function () {
    $this->db->migrate($this->steps);

    expect(fn () => $this->db->transaction(function () {
        $this->db->run("INSERT INTO things (name) VALUES ('a')");
        $this->db->run("INSERT OR ROLLBACK INTO things (name) VALUES ('a')");
    }))->toThrow(PDOException::class, 'UNIQUE');

    // And the next transaction is a real one again.
    expect(fn () => $this->db->transaction(function () {
        $this->db->run("INSERT INTO things (name) VALUES ('b')");
        throw new RuntimeException('stop');
    }))->toThrow(RuntimeException::class, 'stop')
        ->and($this->db->value('SELECT COUNT(*) FROM things'))->toBe(0)
        ->and(fn () => $this->db->transaction(fn () => $this->db->migrate($this->steps)))->toThrow(LogicException::class);
});

it('makes an existing file private, and takes only files', function () {
    chmod($this->path, 0644);
    Database::open($this->path);
    clearstatcache();

    expect(fileperms($this->path) & 0777)->toBe(0600)
        ->and(fn () => Database::open(':memory:'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->db->migrate([['CREATE TABLE a (id INTEGER)']]))->toThrow(InvalidArgumentException::class);
});
