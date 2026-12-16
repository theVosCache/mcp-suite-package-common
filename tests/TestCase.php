<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Support\Env;
use Orchestra\Testbench\TestCase as BaseTestCase;
use TheVosCache\McpSuite\Common\CommonServiceProvider;
use TheVosCache\McpSuite\Common\Tool;

abstract class TestCase extends BaseTestCase
{
    /** The tool a test asked for with useTool(), bound before the providers boot. */
    public static ?Tool $tool = null;

    /** @var array<string, string> */
    public static array $environment = [];

    /** @var list<class-string> providers a test adds after the package's own, as a tool's later providers */
    public static array $laterProviders = [];

    protected function tearDown(): void
    {
        $keys = array_keys(self::$environment);
        if (self::$tool !== null) {
            $keys[] = self::$tool->env('SETUP_EXECUTED');
        }
        foreach ($keys as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
            Env::getRepository()->clear($key);
        }
        self::$tool = null;
        self::$environment = [];
        self::$laterProviders = [];

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [CommonServiceProvider::class, ...self::$laterProviders];
    }

    protected function defineEnvironment($app): void
    {
        foreach (self::$environment as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
        if (self::$tool !== null) {
            $app->instance(Tool::class, self::$tool);
        }
    }
}
