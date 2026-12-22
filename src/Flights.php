<?php

declare(strict_types=1);

namespace EasyTravel;

use DateTimeImmutable;
use PDO;
use PDOException;

final class Flights
{
    private const SORTS = [
        'time' => 'departs_at, price_cents',
        'price' => 'price_cents, departs_at',
    ];

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Upcoming flights with enough seats left. Empty criteria are ignored.
     *
     * @return list<array<string, mixed>>
     */
    public function search(string $origin, string $destination, ?DateTimeImmutable $day, int $seats = 1, string $sort = 'time'): array
    {
        $where = ['departs_at > ?', 'seats_total - seats_booked >= ?'];
        $values = [date('Y-m-d H:i:s'), $seats];
        if ($origin !== '') {
            $where[] = 'origin = ?';
            $values[] = $origin;
        }
        if ($destination !== '') {
            $where[] = 'destination = ?';
            $values[] = $destination;
        }
        if ($day !== null) {
            $where[] = 'departs_at >= ? AND departs_at < ?';
            $values[] = $day->format('Y-m-d 00:00:00');
            $values[] = $day->modify('+1 day')->format('Y-m-d 00:00:00');
        }
        $order = self::SORTS[$sort] ?? self::SORTS['time'];
        $query = $this->db->prepare('SELECT * FROM flights WHERE ' . implode(' AND ', $where) . " ORDER BY $order LIMIT 50");
        $query->execute($values);

        return $query->fetchAll();
    }

    /** @return list<string> */
    public function cities(): array
    {
        return $this->db->query(
            'SELECT origin AS city FROM flights UNION SELECT destination FROM flights ORDER BY city'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return $this->db->query('SELECT * FROM flights ORDER BY departs_at DESC LIMIT 500')->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM flights WHERE id = ?');
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $values = $this->validated($data);
        $this->db->prepare(
            'INSERT INTO flights (origin, destination, departs_at, arrives_at, price_cents, seats_total) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute($values);

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $values = $this->validated($data);
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT seats_booked FROM flights WHERE id = ? FOR UPDATE');
            $query->execute([$id]);
            $booked = $query->fetchColumn();
            if ($booked === false) {
                throw new BookingException('This flight no longer exists.');
            }
            if ($values[5] < $booked) {
                throw new ValidationException(['seats_total' => "$booked seats are already booked on this flight."]);
            }
            $this->db->prepare(
                'UPDATE flights SET origin = ?, destination = ?, departs_at = ?, arrives_at = ?, price_cents = ?, seats_total = ? WHERE id = ?'
            )->execute([...$values, $id]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        try {
            $this->db->prepare('DELETE FROM flights WHERE id = ?')->execute([$id]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1451) {
                throw new BookingException('This flight has bookings, so it cannot be deleted.');
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array{string, string, string, string, int, int}
     */
    private function validated(array $data): array
    {
        $input = new Input($data);
        $origin = $input->text('origin', 'Departure city', 2);
        $destination = $input->text('destination', 'Arrival city', 2);
        $departs = $input->date('departs_at', 'Departure', 'Y-m-d\TH:i');
        $arrives = $input->date('arrives_at', 'Arrival', 'Y-m-d\TH:i');
        $price = $input->price('price', 'Price');
        $seats = $input->integer('seats_total', 'Seats', 1, 900);
        $input->check(mb_strtolower($origin) !== mb_strtolower($destination), 'destination', 'Choose two different cities.');
        $input->check($arrives > $departs, 'arrives_at', 'Arrival must be after departure.');
        $input->validate();

        return [$origin, $destination, $departs->format('Y-m-d H:i:s'), $arrives->format('Y-m-d H:i:s'), $price, $seats];
    }
}
