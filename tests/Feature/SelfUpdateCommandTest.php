<?php

declare(strict_types=1);

use TheVosCache\McpSuite\Common\Tool;

it('refuses in a checkout: only the built PHAR updates itself', function () {
    useTool(new Tool('demo', displayName: 'Demo', repository: 'theVosCache/demo', asset: 'demo'));

    $this->artisan('self-update')
        ->expectsOutputToContain('Only the built Demo updates itself')
        ->assertFailed();
});

it('also answers to selfupdate, without the dash', function () {
    useTool(new Tool('demo', displayName: 'Demo', repository: 'theVosCache/demo', asset: 'demo'));

    $this->artisan('selfupdate')
        ->expectsOutputToContain('Only the built Demo updates itself')
        ->assertFailed();
});

it('points to brew in a cask, and leaves the file as it is', function () {
    $prefix = caskPrefix(token: 'demo-tool');
    $file = "{$prefix}/Caskroom/demo-tool/1.0.0/demo";
    unlink($file);
    // The PHAR runs the real command, without a way to reach the network. The command is inside it, because
    // Phar::running() only answers for code in a PHAR.
    makePhar($file.'.phar', '', ['SelfUpdateCommand.php' => (string) file_get_contents(dirname(__DIR__, 2).'/src/Commands/SelfUpdateCommand.php'), 'index.php' => <<<'PHP'
        <?php
        require getenv('DEMO_AUTOLOAD');
        require __DIR__.'/SelfUpdateCommand.php';
        $app = new class extends Illuminate\Container\Container {
            public function runningUnitTests(): bool { return true; }
        };
        $tool = new TheVosCache\McpSuite\Common\Tool('demo', repository: 'theVosCache/demo', asset: 'demo');
        $strategy = new TheVosCache\McpSuite\Common\Update\GithubReleaseStrategy($tool, new Tests\Support\FakeHttpGet);
        $app->instance(TheVosCache\McpSuite\Common\Tool::class, $tool);
        $app->instance(TheVosCache\McpSuite\Common\Update\SelfUpdater::class, new TheVosCache\McpSuite\Common\Update\SelfUpdater($tool, $strategy));
        $command = new TheVosCache\McpSuite\Common\Commands\SelfUpdateCommand;
        $command->setLaravel($app);
        exit($command->run(new Symfony\Component\Console\Input\ArrayInput([]), new Symfony\Component\Console\Output\StreamOutput(STDOUT)));
        PHP]);
    rename($file.'.phar', $file);
    $before = hash_file('sha256', $file);

    exec('DEMO_AUTOLOAD='.escapeshellarg(dirname(__DIR__, 2).'/vendor/autoload.php').' '.escapeshellarg(PHP_BINARY).' '.escapeshellarg("{$prefix}/bin/demo").' 2>&1', $output, $code);

    expect(trim(implode("\n", $output)))->toBe('Installed with Homebrew. Update with: brew upgrade --cask demo-tool')
        ->and($code)->toBe(1)
        ->and(hash_file('sha256', $file))->toBe($before);
});
