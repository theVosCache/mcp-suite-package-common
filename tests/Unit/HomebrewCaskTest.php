<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Install\HomebrewCask;

it('knows the prefix, the token and the version of a cask', function () {
    $prefix = caskPrefix('demo-tool', '1.2.3');

    $cask = HomebrewCask::fromPath("{$prefix}/Caskroom/demo-tool/1.2.3/demo");

    expect($cask?->prefix)->toBe($prefix)
        ->and($cask->token)->toBe('demo-tool')
        ->and($cask->version)->toBe('1.2.3')
        ->and($cask->updateMessage())->toBe('Installed with Homebrew. Update with: brew upgrade --cask demo-tool');
});

it('is no cask elsewhere, or without the receipt of Homebrew', function () {
    $prefix = caskPrefix();
    unlink("{$prefix}/Caskroom/demo/.metadata/INSTALL_RECEIPT.json");

    expect(HomebrewCask::fromPath("{$prefix}/Caskroom/demo/1.0.0/demo"))->toBeNull()
        ->and(HomebrewCask::fromPath('/Users/me/.bin/demo'))->toBeNull()
        ->and(HomebrewCask::fromPath(''))->toBeNull()
        ->and(HomebrewCask::running())->toBeNull();
});

it('still knows the cask after an upgrade removed its version, and gives the link to the new one', function () {
    $prefix = caskPrefix();
    $file = "{$prefix}/Caskroom/demo/1.0.0/demo";
    rename("{$prefix}/Caskroom/demo/1.0.0", "{$prefix}/Caskroom/demo/1.1.0");
    unlink("{$prefix}/bin/demo");

    expect(HomebrewCask::fromPath($file)?->link())->toBeNull();

    symlink("{$prefix}/Caskroom/demo/1.1.0/demo", "{$prefix}/bin/demo");

    expect(HomebrewCask::fromPath($file)?->link())->toBe("{$prefix}/bin/demo");
});

it('does not take a file in bin that belongs to something else', function () {
    $prefix = caskPrefix();
    unlink("{$prefix}/bin/demo");
    file_put_contents("{$prefix}/other", 'x');
    symlink("{$prefix}/other", "{$prefix}/bin/demo");

    expect(HomebrewCask::fromPath("{$prefix}/Caskroom/demo/1.0.0/demo")?->link())->toBeNull();
});
