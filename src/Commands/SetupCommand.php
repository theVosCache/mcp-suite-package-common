<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Symfony\Component\Console\Input\InputOption;
use TheVosCache\McpSuite\Common\Home\HomeFolder;
use TheVosCache\McpSuite\Common\Setup\EnvFile;
use TheVosCache\McpSuite\Common\Setup\Setting;
use TheVosCache\McpSuite\Common\Setup\SetupDefinition;
use TheVosCache\McpSuite\Common\Time\LocalTime;
use TheVosCache\McpSuite\Common\Tool;

/**
 * Sets the tool up: its home folder, the settings it asks (or takes from options), the .env in the home, the tool's
 * own step afterwards, and only then the flag that it is set up. Run again, it shows the current values and changes
 * only what the user changes.
 */
final class SetupCommand extends Command
{
    protected $name = 'setup';

    protected $description = 'Set up: the home folder, your settings (.env) and what the tool needs';

    protected function configure(): void
    {
        parent::configure();

        foreach ($this->definition()->settings() as $setting) {
            $this->addOption($setting->option, null, InputOption::VALUE_REQUIRED, $setting->question);
        }
    }

    public function handle(Tool $tool, HomeFolder $home): int
    {
        $home->ensure();
        $this->line("Home folder: {$home->path}");

        $envFile = (string) $this->laravel->make('mcp-suite-common.env_file');
        $current = EnvFile::read($envFile);

        $values = [];
        foreach ($this->definition()->settings() as $setting) {
            $value = $this->valueFor($setting, $current[$setting->key] ?? null);
            $problem = $setting->problem($value);
            if ($problem !== null) {
                $this->error($problem);

                return self::FAILURE;
            }
            $values[$setting->key] = $value;
        }

        EnvFile::write($envFile, $values);
        $this->info("Saved the settings in {$envFile}.");

        $zoneProblem = LocalTime::problem($current[$tool->env('TIMEZONE')] ?? null);
        if ($zoneProblem !== null) {
            $this->warn($zoneProblem);
        }

        if (! $this->definition()->afterSetup($this)) {
            $this->error("{$tool->displayName} is not set up: the last step failed. Fix it and run `{$tool->name} setup` again.");

            return self::FAILURE;
        }

        $flag = $tool->env('SETUP_EXECUTED');
        EnvFile::write($envFile, [$flag => 'true']);
        putenv("{$flag}=true");
        $_ENV[$flag] = $_SERVER[$flag] = 'true';
        Env::getRepository()->set($flag, 'true');
        $this->info("{$tool->displayName} is set up.");

        return self::SUCCESS;
    }

    private function valueFor(Setting $setting, ?string $current): string
    {
        $option = $this->option($setting->option);
        if (is_string($option)) {
            return $setting->normalise($option);
        }

        if (! $this->input->isInteractive()) {
            return $setting->normalise($current ?? $setting->default ?? '');
        }

        if ($setting->secret) {
            $question = $current !== null && $current !== '' ? "{$setting->question} (leave empty to keep the current one)" : $setting->question;
            $answer = (string) $this->secret($question);

            return $answer === '' ? (string) $current : $setting->normalise($answer);
        }

        return $setting->normalise((string) $this->ask($setting->question, $current ?? $setting->default));
    }

    private function definition(): SetupDefinition
    {
        return app(SetupDefinition::class);
    }
}
