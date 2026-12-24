<?php

declare(strict_types=1);

namespace TheVosCache\McpSuite\Common\Sqlite;

use RuntimeException;

/**
 * The database has schema steps this version of the tool does not know, so it is left alone.
 */
final class DatabaseTooNew extends RuntimeException {}
