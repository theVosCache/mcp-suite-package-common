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

    expect(fn () => $this->db->migrate([1 => $this->steps[1]]))->toThrow(DatabaseTooNew::class, 'newer version');
});
