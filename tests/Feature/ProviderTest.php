<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;
use Tests\TestCase;
use TheVosCache\McpSuite\Common\Commands\SelfUpdateCommand;
use TheVosCache\McpSuite\Common\Home\HomeFolder;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Tool;
use TheVosCache\McpSuite\Common\Update\GhHttpGet;
use TheVosCache\McpSuite\Common\Update\HttpGet;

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

it('looks for updates through gh first', function () {
    useTool(new Tool('demo', repository: 'theVosCache/demo', asset: 'demo'));

    expect(app(HttpGet::class))->toBeInstanceOf(GhHttpGet::class);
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

/** Laravel Zero's own self-update, which its updater registers in a PHAR after the tool's providers booted. */
final class FrameworkSelfUpdate extends Command
{
    protected $signature = 'self-update';

    public function handle(): int
    {
        return self::SUCCESS;
    }
}

final class FrameworkUpdaterProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->commands([FrameworkSelfUpdate::class]);
    }
}

it('keeps its self-update when the framework registers one of the same name later', function () {
    TestCase::$laterProviders = [FrameworkUpdaterProvider::class];
    useTool(new Tool('demo', repository: 'theVosCache/demo', asset: 'demo'));

    expect(Artisan::all()['self-update'])->toBeInstanceOf(SelfUpdateCommand::class)
        ->and(Artisan::all()['selfupdate'])->toBeInstanceOf(SelfUpdateCommand::class);
});
