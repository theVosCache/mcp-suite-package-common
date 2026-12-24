<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Support\LogFile;

it('writes one private line per entry, with the time in UTC', function () {
    $log = new LogFile(temporaryFolder().'/log/tool.log');
    $log->write('started');
    $log->write("two\nlines \x1B[31mred");
    clearstatcache();

    $lines = file($log->path, FILE_IGNORE_NEW_LINES);
    expect($lines)->toHaveCount(2)
        ->and($lines[0])->toMatch('/^\[\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ\] started$/')
        ->and($lines[1])->toEndWith('two lines  [31mred')
        ->and(fileperms($log->path) & 0777)->toBe(0600);
});

it('gives the last lines, oldest first', function () {
    $log = new LogFile(temporaryFolder().'/tool.log');
    expect($log->tail(5))->toBe([]);
    file_put_contents($log->path, "one\ntwo\nthree\n");

    expect($log->tail(2))->toBe(['two', 'three'])
        ->and($log->tail(9))->toBe(['one', 'two', 'three'])
        ->and($log->tail(0))->toBe([]);
});

it('reads only the end of a big file, and no half line', function () {
    $path = temporaryFolder().'/big.log';
    file_put_contents($path, str_repeat(str_repeat('x', 99)."\n", 12_000)."last\n");

    $lines = LogFile::tailOf($path, 20_000);
    expect(end($lines))->toBe('last')
        ->and(count($lines))->toBeLessThan(12_000)
        ->and(strlen($lines[0]))->toBe(99);
});

it('starts again past its maximum size and keeps the old file once', function () {
    $log = new LogFile(temporaryFolder().'/tool.log', 50);
    foreach (['first entry', 'second entry', 'third entry'] as $line) {
        $log->write($line);
    }

    expect((string) file_get_contents($log->path))->toContain('third entry')->not->toContain('first entry')
        ->and((string) file_get_contents($log->path.'.1'))->toContain('first entry')
        ->and(array_map(fn (string $line): string => substr($line, 23), $log->tail(9)))->toBe(['first entry', 'second entry', 'third entry'])
        ->and($log->tail(1)[0])->toContain('third entry');
});

it('does not stop the tool when it cannot write', function () {
    $file = temporaryFolder().'/file';
    touch($file);
    set_error_handler(fn (): bool => true); // PHPUnit also reports warnings the code silenced
    try {
        (new LogFile($file.'/tool.log'))->write('lost');
    } finally {
        restore_error_handler();
    }

    expect(is_file($file.'/tool.log'))->toBeFalse();
});

it('gives no half line of a line longer than what it reads', function () {
    $path = temporaryFolder().'/long.log';
    file_put_contents($path, str_repeat('x', 1_500_000));
    expect(LogFile::tailOf($path, 5))->toBe([]);

    file_put_contents($path, "\nlast\n", FILE_APPEND);
    expect(LogFile::tailOf($path, 5))->toBe(['last']);
});

it('loses no line when several processes write', function () {
    $path = temporaryFolder().'/busy.log';
    $script = 'require $argv[1]; $log = new TheVosCache\McpSuite\Common\Support\LogFile($argv[2], 8000); for ($i = 0; $i < 100; $i++) { $log->write("{$argv[3]}-{$i}"); }';
    $processes = array_map(fn (int $number) => proc_open([PHP_BINARY, '-r', $script, dirname(__DIR__, 2).'/vendor/autoload.php', $path, (string) $number], [], $pipes), range(1, 4));
    foreach ($processes as $process) {
        proc_close($process);
    }

    // 400 lines of about 28 bytes: started again once.
    expect((new LogFile($path))->tail(1_000))->toHaveCount(400)
        ->and(is_file($path.'.1'))->toBeTrue();
});

it('leaves no gap when the file is too big to read whole', function () {
    $log = new LogFile(temporaryFolder().'/tool.log');
    file_put_contents($log->path.'.1', "older\n");
    file_put_contents($log->path, str_repeat(str_repeat('x', 99)."\n", 12_000));

    expect($log->tail(20_000))->not->toContain('older');
});
