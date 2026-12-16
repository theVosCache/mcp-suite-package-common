<?php

declare(strict_types=1);

arch('every class uses strict types')
    ->expect('TheVosCache\McpSuite\Common')
    ->toUseStrictTypes();

arch('no debugging left behind')
    ->expect(['dd', 'dump', 'var_dump', 'ray'])
    ->not->toBeUsed();

it('has strict types in every PHP file, tests included', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2), FilesystemIterator::SKIP_DOTS));
    $missing = [];
    foreach ($files as $file) {
        $path = $file->getPathname();
        if ($file->getExtension() !== 'php' || str_contains($path, '/vendor/')) {
            continue;
        }
        if (! str_contains((string) file_get_contents($path), 'declare(strict_types=1);')) {
            $missing[] = $path;
        }
    }

    expect($missing)->toBe([]);
});

it('names no tool in its code', function () {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src', FilesystemIterator::SKIP_DOTS));
    $found = [];
    foreach ($files as $file) {
        $code = strtolower((string) file_get_contents($file->getPathname()));
        foreach (['mcp-gateway', 'togglmultitimer', 'aibus', 'mdvrc'] as $tool) {
            if (str_contains($code, $tool)) {
                $found[] = basename($file->getPathname()).': '.$tool;
            }
        }
    }

    expect($found)->toBe([]);
});
