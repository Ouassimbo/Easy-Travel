<?php

// Child process for the concurrency test: waits for the start time, then books.

declare(strict_types=1);

use EasyTravel\BookingException;
use EasyTravel\Bookings;
use EasyTravel\Database;
use EasyTravel\Payment\SandboxGateway;

// DB_NAME is inherited from the test run, so this uses the test database.
require dirname(__DIR__, 2) . '/src/bootstrap.php';

[, $user, $flight, $start] = $argv;
$bookings = new Bookings(Database::connection(), new SandboxGateway());
$form = [
    'passenger_name' => 'Racer',
    'seats' => '1',
    'idempotency_key' => bin2hex(random_bytes(16)),
    'card' => ['number' => SandboxGateway::APPROVED, 'month' => '12', 'year' => (string) ((int) date('Y') + 2), 'cvc' => '123'],
];
time_sleep_until(max((float) $start, microtime(true) + 0.001));
try {
    $bookings->book((int) $user, (int) $flight, $form);
    echo 'booked';
} catch (BookingException) {
    echo 'full';
}
