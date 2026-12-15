<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Support\AtomicFile;

it('writes the content and leaves no temporary file behind', function () {
    $folder = temporaryFolder();
    $path = $folder.'/data.json';

    AtomicFile::write($path, '{"a":1}');

    expect(file_get_contents($path))->toBe('{"a":1}')
        ->and(glob($folder.'/*'))->toBe([$path])
        ->and(glob($folder.'/.*.tmp'))->toBe([]);
});

it('replaces an existing file', function () {
    $path = temporaryFolder().'/data.txt';
    AtomicFile::write($path, 'old');

    AtomicFile::write($path, 'new');

    expect(file_get_contents($path))->toBe('new');
});

it('is private by default: files 0600, new folders 0700', function () {
    $path = temporaryFolder().'/new/deeper/secret.txt';

    AtomicFile::write($path, 'secret');

    expect(fileperms($path) & 0777)->toBe(0600)
        ->and(fileperms(dirname($path)) & 0777)->toBe(0700)
        ->and(fileperms(dirname($path, 2)) & 0777)->toBe(0700);
});

it('never changes the mode of a folder that already existed', function () {
    $parent = temporaryFolder().'/shared';
    mkdir($parent);
    chmod($parent, 0755);

    AtomicFile::write($parent.'/new/file.txt', 'x');

    expect(fileperms($parent) & 0777)->toBe(0755)
        ->and(fileperms($parent.'/new') & 0777)->toBe(0700);
});

it('writes the mode the caller asks for, also with execute bits', function () {
    $folder = temporaryFolder();

    AtomicFile::write($folder.'/readable.plist', 'x', 0644);
    AtomicFile::write($folder.'/run.sh', 'x', 0755);

    expect(fileperms($folder.'/readable.plist') & 0777)->toBe(0644)
        ->and(fileperms($folder.'/run.sh') & 0777)->toBe(0755);
});

it('gives the temporary file its final mode before any content is written', function () {
    $folder = temporaryFolder();
    $seen = [];

    AtomicFile::write($folder.'/secret.txt', 'secret', 0600, function (string $temporary) use (&$seen) {
        $seen = ['mode' => fileperms($temporary) & 0777, 'size' => filesize($temporary)];
    });

    expect($seen)->toBe(['mode' => 0600, 'size' => 0]);
});

it('keeps the umask of the process as it was', function () {
    $before = umask();

    AtomicFile::write(temporaryFolder().'/a.txt', 'a', 0600);
    AtomicFile::write(temporaryFolder().'/b.txt', 'b', 0644);

    expect(umask())->toBe($before);
});

it('never shows a reader half a file', function () {
    $path = temporaryFolder().'/big.txt';
    $big = static fn (string $letter): string => str_repeat($letter, 2_000_000);
    AtomicFile::write($path, $big('a'));

    $reader = proc_open([PHP_BINARY, '-r', '
        $path = $argv[1]; $bad = 0;
        for ($i = 0; $i < 400; $i++) {
            $content = @file_get_contents($path);
            if ($content === false || strlen($content) !== 2000000 || trim($content, $content[0]) !== "") { $bad++; }
        }
        echo $bad;
    ', $path], [1 => ['pipe', 'w']], $pipes);

    foreach (['b', 'c', 'd', 'e', 'f', 'g', 'h', 'i'] as $letter) {
        AtomicFile::write($path, $big($letter));
    }

    $bad = stream_get_contents($pipes[1]);
    proc_close($reader);

    expect($bad)->toBe('0');
});

it('creates a folder with ensureDirectory and leaves an existing one alone', function () {
    $folder = temporaryFolder().'/a/b';

    AtomicFile::ensureDirectory($folder);
    AtomicFile::ensureDirectory($folder);

    expect(is_dir($folder))->toBeTrue()
        ->and(fileperms($folder) & 0777)->toBe(0700);
});

it('deletes a folder with everything in it, without following links', function () {
    $root = temporaryFolder();
    $outside = $root.'/outside';
    mkdir($outside);
    file_put_contents($outside.'/keep.txt', 'keep');
    $folder = $root.'/remove';
    mkdir($folder.'/sub', 0700, true);
    file_put_contents($folder.'/sub/file.txt', 'x');
    symlink($outside, $folder.'/link');

    AtomicFile::deleteDirectory($folder);
    AtomicFile::deleteDirectory($folder);

    expect(is_dir($folder))->toBeFalse()
        ->and(file_get_contents($outside.'/keep.txt'))->toBe('keep');
});

it('says plainly when it cannot write', function () {
    $folder = temporaryFolder().'/locked';
    mkdir($folder, 0500);

    expect(fn () => AtomicFile::write($folder.'/x.txt', 'x'))
        ->toThrow(RuntimeException::class, 'Cannot write');

    chmod($folder, 0700);
});
