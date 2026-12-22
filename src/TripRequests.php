<?php

declare(strict_types=1);

namespace EasyTravel;

use PDO;

/** "Plan my trip" requests that the agency answers by hand. */
final class TripRequests
{
    public function __construct(private readonly PDO $db)
    {
    }

    /** @param array<string, mixed> $data */
    public function submit(array $data): void
    {
        $input = new Input($data);
        $name = $input->text('name', 'Name', 2);
        $email = $input->email('email');
        $phone = $input->text('phone', 'Phone', 6, 30);
        $input->check(preg_match('/^\+?[0-9 ().-]+$/', $phone) === 1, 'phone', 'Enter a valid phone number.');
        $destination = $input->text('destination', 'Destination', 2);
        $guests = $input->integer('guests', 'Guests', 1, 50);
        $arrival = $input->date('arrival_date', 'Arrival');
        $leaving = $input->date('leaving_date', 'Leaving');
        $input->check($arrival >= new \DateTimeImmutable('today'), 'arrival_date', 'Arrival cannot be in the past.');
        $input->check($leaving >= $arrival, 'leaving_date', 'Leaving must be on or after arrival.');
        $input->validate();

        $this->db->prepare(
            'INSERT INTO trip_requests (name, email, phone, destination, guests, arrival_date, leaving_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$name, $email, $phone, $destination, $guests, $arrival->format('Y-m-d'), $leaving->format('Y-m-d'), date('Y-m-d H:i:s')]);
    }

    /** @return list<array<string, mixed>> */
    public function latest(): array
    {
        return $this->db->query('SELECT * FROM trip_requests ORDER BY id DESC LIMIT 100')->fetchAll();
    }
}
