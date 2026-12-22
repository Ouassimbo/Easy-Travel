<?php

declare(strict_types=1);

namespace EasyTravel\Tests;

use EasyTravel\Bookings;
use EasyTravel\Database;
use EasyTravel\Env;
use EasyTravel\Flights;
use EasyTravel\Payment\SandboxGateway;
use EasyTravel\UserAccounts;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected PDO $db;

    protected function setUp(): void
    {
        $this->db = Database::install(Env::get('DB_NAME'));
        foreach (['bookings', 'flights', 'login_attempts', 'trip_requests', 'users'] as $table) {
            $this->db->exec("DELETE FROM $table");
        }
    }

    protected function bookings(): Bookings
    {
        return new Bookings($this->db, new SandboxGateway());
    }

    protected function user(string $email = 'sara@example.com'): int
    {
        return (new UserAccounts($this->db))->register([
            'name' => 'Sara', 'email' => $email, 'password' => 'correct horse', 'password_confirm' => 'correct horse',
        ]);
    }

    /** @param array<string, string> $changes */
    protected function flight(array $changes = []): int
    {
        return (new Flights($this->db))->create($changes + [
            'origin' => 'Casablanca',
            'destination' => 'Paris',
            'departs_at' => date('Y-m-d\T10:00', strtotime('+3 days')),
            'arrives_at' => date('Y-m-d\T13:00', strtotime('+3 days')),
            'price' => '1200.50',
            'seats_total' => '3',
        ]);
    }

    /** @return array<string, mixed> */
    protected static function form(int $seats = 1, string $card = SandboxGateway::APPROVED): array
    {
        return [
            'passenger_name' => 'Sara B',
            'seats' => (string) $seats,
            'idempotency_key' => bin2hex(random_bytes(16)),
            'card' => ['number' => $card, 'month' => '12', 'year' => (string) ((int) date('Y') + 2), 'cvc' => '123'],
        ];
    }

    protected function seatsBooked(int $flight): int
    {
        return (int) (new Flights($this->db))->find($flight)['seats_booked'];
    }
}
