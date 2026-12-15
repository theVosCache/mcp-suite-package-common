<?php

declare(strict_types=1);

use Tests\TestCase;
use TheVosCache\McpSuite\Common\Tool;

uses(TestCase::class)->in('Feature');

/**
 * A new empty folder in the system's temporary folder, removed after the test.
 */
function temporaryFolder(): string
{
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mcp-suite-common-'.bin2hex(random_bytes(4));
    mkdir($folder, 0700, true);
    $GLOBALS['__temporaryFolders'][] = $folder;

    return $folder;
}

afterEach(function () {
    foreach ($GLOBALS['__temporaryFolders'] ?? [] as $folder) {
        if (is_dir($folder)) {
            exec('rm -rf '.escapeshellarg($folder));
        }
    }
    $GLOBALS['__temporaryFolders'] = [];
});

/**
 * A real PHAR at $path that prints $says when run. PHARs can only be written with phar.readonly off, so a separate
 * PHP process makes it.
 */
function makePhar(string $path, string $says): string
{
    $script = '$p = new Phar($argv[1]); $p->addFromString("index.php", "<?php echo ".var_export($argv[2], true).";"); $p->setStub($p->createDefaultStub("index.php"));';
    exec(escapeshellarg(PHP_BINARY).' -d phar.readonly=0 -r '.escapeshellarg($script).' '.escapeshellarg($path).' '.escapeshellarg($says), $output, $code);
    if ($code !== 0) {
        throw new RuntimeException('Could not make a PHAR: '.implode("\n", $output));
    }

    return $path;
}

/**
 * What a PHAR prints when run.
 */
function runPhar(string $path): string
{
    return (string) shell_exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($path));
}

/**
 * The GitHub API's answer for a latest release with one asset.
 */
function githubRelease(string $tag, string $asset, ?string $content, bool $withDigest = true): string
{
    return json_encode([
        'tag_name' => $tag,
        'assets' => $content === null ? [] : [[
            'name' => $asset,
            'browser_download_url' => "https://github.com/download/{$tag}/{$asset}",
            ...($withDigest ? ['digest' => 'sha256:'.hash('sha256', $content)] : []),
        ]],
    ], JSON_THROW_ON_ERROR);
}

/**
 * Restart the app as this tool, with a temporary home (through <TOOL>_HOME) and these .env values. Returns the home.
 *
 * @param  array<string, string>  $environment
 */
function useTool(Tool $tool, array $environment = []): string
{
    $home = temporaryFolder().'/home';
    TestCase::$tool = $tool;
    TestCase::$environment = [$tool->env('HOME') => $home, ...$environment];
    test()->refreshApplication();

    return $home;
}
