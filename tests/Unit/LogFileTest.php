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

    expect(implode(' ', $log->tail(9)))->toContain('third entry')->not->toContain('first entry')
        ->and((string) file_get_contents($log->path.'.1'))->toContain('first entry');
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
