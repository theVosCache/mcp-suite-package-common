<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Update;

use SensitiveParameter;

/**
 * A login of the gh CLI. The token stays in memory and only goes to gh itself, in its environment.
 */
final readonly class GhLogin
{
    /**
     * @param  string|null  $account  null: the account that is active in gh
     */
    public function __construct(public ?string $account, #[SensitiveParameter] public string $token) {}

    public function describe(): string
    {
        return $this->account === null ? "gh's active login" : "gh's login for {$this->account}";
    }

    /**
     * @return array<string, string|null>
     */
    public function __debugInfo(): array
    {
        return ['account' => $this->account, 'token' => '(hidden)'];
    }
}
