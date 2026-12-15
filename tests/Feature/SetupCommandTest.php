<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use TheVosCache\McpSuite\Common\Setup\EnvFile;
use TheVosCache\McpSuite\Common\Setup\Setting;
use TheVosCache\McpSuite\Common\Setup\SetupDefinition;
use TheVosCache\McpSuite\Common\Tool;

/**
 * A demo tool's setup: one plain setting with a check, one secret, and a hook that can fail.
 */
function demoSetup(bool $hookSucceeds = true): object
{
    return new class($hookSucceeds) implements SetupDefinition
    {
        public int $hookRuns = 0;

        public function __construct(private bool $hookSucceeds) {}

        public function settings(): array
        {
            return [
                new Setting('DEMO_PERSON', 'person', 'Your name', default: 'me', lowercase: true, check: fn (string $value) => preg_match('/^[a-z]+$/', $value) === 1 ? null : "'{$value}' must be lowercase letters."),
                new Setting('DEMO_TOKEN', 'token', 'Your API token', secret: true),
            ];
        }

        public function afterSetup(Command $command): bool
        {
            $this->hookRuns++;
            $command->line('hook ran');

            return $this->hookSucceeds;
        }

        public function allowedBeforeSetup(): array
        {
            return ['demo:hello'];
        }
    };
}

beforeEach(function () {
    $this->home = useTool(new Tool('demo'));
    $this->envFile = $this->home.'/.env';
    app()->instance('mcp-suite-common.env_file', $this->envFile);
});

it('writes the settings and the flag with --no-interaction and options', function () {
    app()->instance(SetupDefinition::class, $setup = demoSetup());

    $this->artisan('setup', ['--person' => 'matthijs', '--token' => 's3cret-value', '--no-interaction' => true])
        ->expectsOutputToContain('hook ran')
        ->doesntExpectOutputToContain('s3cret-value')
        ->assertSuccessful();

    expect(EnvFile::read($this->envFile))->toBe(['DEMO_PERSON' => 'matthijs', 'DEMO_TOKEN' => 's3cret-value', 'DEMO_SETUP_EXECUTED' => 'true'])
        ->and(fileperms($this->envFile) & 0777)->toBe(0600)
        ->and(fileperms($this->home) & 0777)->toBe(0700)
        ->and($setup->hookRuns)->toBe(1);
});

it('asks each setting, the secret hidden, and keeps the current values as defaults', function () {
    app()->instance(SetupDefinition::class, demoSetup());
    EnvFile::write($this->envFile, ['OTHER' => 'kept', 'DEMO_PERSON' => 'anna', 'DEMO_TOKEN' => 'old-token']);

    $this->artisan('setup')
        ->expectsQuestion('Your name', 'anna')
        ->expectsQuestion('Your API token (leave empty to keep the current one)', '')
        ->doesntExpectOutputToContain('old-token')
        ->assertSuccessful();

    expect(EnvFile::read($this->envFile))->toBe(['OTHER' => 'kept', 'DEMO_PERSON' => 'anna', 'DEMO_TOKEN' => 'old-token', 'DEMO_SETUP_EXECUTED' => 'true']);
});

it('stops at a value that fails its check, and writes nothing', function () {
    app()->instance(SetupDefinition::class, demoSetup());

    $this->artisan('setup', ['--person' => 'Not Valid', '--token' => 'x', '--no-interaction' => true])
        ->expectsOutputToContain("'not valid' must be lowercase letters.")
        ->assertFailed();

    expect(file_exists($this->envFile))->toBeFalse();
});

it('leaves the flag unset when the hook fails', function () {
    app()->instance(SetupDefinition::class, demoSetup(hookSucceeds: false));

    $this->artisan('setup', ['--person' => 'matthijs', '--token' => 'x', '--no-interaction' => true])->assertFailed();

    expect(EnvFile::read($this->envFile))->toBe(['DEMO_PERSON' => 'matthijs', 'DEMO_TOKEN' => 'x']);
});

it('reports a time zone it does not know', function () {
    app()->instance(SetupDefinition::class, demoSetup());
    EnvFile::write($this->envFile, ['DEMO_TIMEZONE' => 'Mars/Olympus']);

    $this->artisan('setup', ['--person' => 'matthijs', '--token' => 'x', '--no-interaction' => true])
        ->expectsOutputToContain("'Mars/Olympus' is not a time zone")
        ->assertSuccessful();
});
