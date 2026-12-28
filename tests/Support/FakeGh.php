<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * A gh CLI that is a real program in the PATH, but answers from files in its folder and never reaches GitHub. It
 * writes down its arguments and the part of its environment that matters.
 */
final class FakeGh
{
    private const string SCRIPT = <<<'SH'
        #!/bin/sh
        here="${0%/*}"
        # Waits for the end of the input, so a gh that could ask something would hang here.
        cat > /dev/null
        echo "$*" >> "$here/calls"
        env | grep -E '^(GH_[A-Z_]+|GITHUB_TOKEN|DEBUG|CLICOLOR_FORCE|NO_COLOR)=' | sort > "$here/environment-$1"
        name=""
        case "$1 $2" in
            "auth token") [ "$5" = "--user" ] && name="token-$6" || name="token-active" ;;
            "api --header")
                case "$3" in *octet-stream) name="file" ;; *) name="release" ;; esac
                if ! grep -qxF "$GH_TOKEN" "$here"/token-*; then echo "gh: Bad credentials (HTTP 401)" >&2; exit 1; fi ;;
        esac
        [ -f "$here/$name.sleep" ] && exec sleep 30
        if [ -f "$here/$name.error" ]; then echo '{"message":"an error"}'; cat "$here/$name.error" >&2; exit 1; fi
        if [ -f "$here/$name" ]; then exec cat "$here/$name"; fi
        echo "no answer for $name" >&2
        exit 1
        SH;

    private readonly string $folder;

    private readonly string $path;

    public function __construct(bool $installed = true)
    {
        $this->folder = temporaryFolder();
        $this->path = (string) getenv('PATH');
        if ($installed) {
            file_put_contents("{$this->folder}/gh", self::SCRIPT);
            chmod("{$this->folder}/gh", 0755);
        }
        // Only the programs the script needs next to it: the computer's own gh is never found.
        foreach (['cat', 'env', 'grep', 'sort', 'sleep'] as $program) {
            symlink(is_file("/bin/{$program}") ? "/bin/{$program}" : "/usr/bin/{$program}", "{$this->folder}/{$program}");
        }
        putenv("PATH={$this->folder}");
        $_SERVER['PATH'] = $this->folder;
    }

    public function restore(): void
    {
        putenv("PATH={$this->path}");
        $_SERVER['PATH'] = $this->path;
    }

    /** A login for this account, or (null) the one that is active. */
    public function loggedIn(?string $account, string $token): self
    {
        return $this->put('token-'.($account ?? 'active'), $token."\n");
    }

    public function answers(string $release, string $file): self
    {
        return $this->put('release', $release)->put('file', $file);
    }

    /** @param  'release'|'file'|'token-active'  $what */
    public function fails(string $what, string $error): self
    {
        return $this->put("{$what}.error", $error."\n");
    }

    /** @param  'release'|'file'|'token-active'  $what */
    public function hangs(string $what): self
    {
        return $this->put("{$what}.sleep", '');
    }

    /**
     * @return list<string> the arguments of every call
     */
    public function calls(): array
    {
        return is_file("{$this->folder}/calls") ? (array) file("{$this->folder}/calls", FILE_IGNORE_NEW_LINES) : [];
    }

    /**
     * @param  'auth'|'api'  $command
     * @return array<string, string>
     */
    public function environment(string $command): array
    {
        return (array) parse_ini_file("{$this->folder}/environment-{$command}", false, INI_SCANNER_RAW);
    }

    private function put(string $name, string $content): self
    {
        file_put_contents("{$this->folder}/{$name}", $content);

        return $this;
    }
}
