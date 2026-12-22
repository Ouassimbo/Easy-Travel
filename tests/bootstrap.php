<?php

declare(strict_types=1);

// Tests use their own database, so they never touch real data.
putenv('DB_NAME=' . (getenv('TEST_DB_NAME') ?: 'easy_travel_test'));

require dirname(__DIR__) . '/src/bootstrap.php';
require __DIR__ . '/support/DatabaseTestCase.php';
