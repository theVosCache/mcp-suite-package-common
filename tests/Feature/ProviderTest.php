<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use TheVosCache\McpSuite\Common\Home\HomeFolder;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Tool;

afterEach(fn () => LocalTime::reset());

it('registers nothing tool-specific until the tool binds its Tool', function () {
    expect(array_keys(Artisan::all()))->not->toContain('build', 'setup')
        ->and(app()->bound(HomeFolder::class))->toBeFalse();
});

it('gives the tool its home and its commands once the Tool is bound', function () {
    $home = useTool(new Tool('demo', repository: 'theVosCache/demo', asset: 'demo'));

    expect(app(HomeFolder::class)->path)->toBe($home)
        ->and(array_keys(Artisan::all()))->toContain('build', 'setup', 'self-update');
});

it('leaves self-update out for a tool without a release source', function () {
    useTool(new Tool('demo'));

    expect(array_keys(Artisan::all()))->not->toContain('self-update');
});

it('sets the display zone from <TOOL>_TIMEZONE', function () {
    useTool(new Tool('demo'), ['DEMO_TIMEZONE' => 'Asia/Tokyo']);

    expect(LocalTime::zone()->getName())->toBe('Asia/Tokyo')
        ->and(config('app.timezone'))->toBe('UTC');
});
