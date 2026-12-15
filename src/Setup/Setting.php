<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Setup;

use Closure;

/**
 * One setting `setup` asks: its .env key, the command option that gives it, the question, the default when the
 * .env has none, whether it is a secret (asked hidden, never printed), and a check that returns a plain sentence when
 * the value is wrong. Values are trimmed; a setting may lowercase them.
 */
final readonly class Setting
{
    /**
     * @param  (Closure(string): ?string)|null  $check
     */
    public function __construct(
        public string $key,
        public string $option,
        public string $question,
        public ?string $default = null,
        public bool $secret = false,
        public ?Closure $check = null,
        public bool $lowercase = false,
    ) {}

    public function normalise(string $value): string
    {
        $value = trim($value);

        return $this->lowercase ? strtolower($value) : $value;
    }

    public function problem(string $value): ?string
    {
        return $this->check === null ? null : ($this->check)($value);
    }
}
