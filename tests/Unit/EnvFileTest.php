<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Setup\EnvFile;

it('sets keys and keeps every other line as it was', function () {
    $existing = "# my notes\nOTHER=1\nDEMO_NAME=old\n#DEMO_ZONE=UTC\n";

    $text = EnvFile::with($existing, ['DEMO_NAME' => 'new', 'DEMO_ZONE' => 'Europe/Amsterdam', 'DEMO_NEW' => 'x']);

    expect($text)->toBe("# my notes\nOTHER=1\nDEMO_NAME=new\nDEMO_ZONE=Europe/Amsterdam\nDEMO_NEW=x\n");
});

it('quotes values that need it', function () {
    expect(EnvFile::with('', ['A' => 'two words', 'B' => 'plain', 'C' => '', 'D' => 'has"quote']))
        ->toBe("A=\"two words\"\nB=plain\nC=\nD=\"has\\\"quote\"\n");
});

it('reads a file, or nothing when there is none', function () {
    $path = temporaryFolder().'/.env';
    file_put_contents($path, "A=1\nB=\"two words\"\n");

    expect(EnvFile::read($path))->toBe(['A' => '1', 'B' => 'two words'])
        ->and(EnvFile::read($path.'.missing'))->toBe([]);
});

it('writes the file private, atomically', function () {
    $path = temporaryFolder().'/home/.env';

    EnvFile::write($path, ['A' => '1']);
    EnvFile::write($path, ['B' => '2']);

    expect(file_get_contents($path))->toBe("A=1\nB=2\n")
        ->and(fileperms($path) & 0777)->toBe(0600);
});
