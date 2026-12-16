<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Secrets;

use RuntimeException;

/**
 * Something wrong with a secret or the store, said as a plain sentence. Never holds a secret value.
 */
final class SecretProblem extends RuntimeException {}
