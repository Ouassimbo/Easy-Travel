<?php

declare(strict_types=1);

namespace EasyTravel;

use EasyTravel\Payment\Gateway;
use PDO;

final class Bookings
{
    public const MAX_SEATS = 9;

    // No 0/O or 1/I: references are read aloud and typed by hand.
    private const REFERENCE_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const SELECT = 'SELECT b.*, f.origin, f.destination, f.departs_at, f.arrives_at, u.email AS user_email
        FROM bookings b JOIN flights f ON f.id = b.flight_id JOIN users u ON u.id = b.user_id ';

    public function __construct(private readonly PDO $db, private readonly Gateway $gateway)
    {
    }

    /**
     * Books seats and returns the booking reference.
     *
     * The flight row stays locked until the commit, so two travellers cannot
     * both take the last seat. Sending the same form twice returns the first
     * booking instead of charging again.
     *
     * @param array<string, mixed> $data
     */
    public function book(int $userId, int $flightId, array $data): string
    {
        $input = new Input($data);
        $passenger = $input->text('passenger_name', 'Passenger name', 2);
        $seats = $input->integer('seats', 'Seats', 1, self::MAX_SEATS);
        $key = is_string($data['idempotency_key'] ?? null) ? $data['idempotency_key'] : '';
        $input->check(preg_match('/^[a-f0-9]{32}$/', $key) === 1, 'idempotency_key', 'The form has expired. Reload the page.');
        $input->validate();

        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT * FROM flights WHERE id = ? FOR UPDATE');
            $query->execute([$flightId]);
            $flight = $query->fetch();

            // A locking read sees the latest commit, even inside this transaction.
            $query = $this->db->prepare('SELECT reference FROM bookings WHERE user_id = ? AND idempotency_key = ? FOR UPDATE');
            $query->execute([$userId, $key]);
            $existing = $query->fetchColumn();
            if ($existing !== false) {
                $this->db->rollBack();

                return $existing;
            }

            if ($flight === false) {
                throw new BookingException('This flight no longer exists.');
            }
            if ($flight['departs_at'] <= date('Y-m-d H:i:s')) {
                throw new BookingException('This flight has already left.');
            }
            $left = $flight['seats_total'] - $flight['seats_booked'];
            if ($seats > $left) {
                throw new BookingException($left === 0 ? 'This flight is full.' : "Only $left seat(s) left on this flight.");
            }

            $this->db->prepare('UPDATE flights SET seats_booked = seats_booked + ? WHERE id = ?')->execute([$seats, $flightId]);
            $total = $flight['price_cents'] * $seats;
            $receipt = $this->gateway->charge($total, is_array($data['card'] ?? null) ? $data['card'] : []);
            $reference = $this->newReference();
            $this->db->prepare(
                'INSERT INTO bookings (reference, idempotency_key, user_id, flight_id, passenger_name, seats, total_cents, payment_reference, card_last4, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$reference, $key, $userId, $flightId, $passenger, $seats, $total, $receipt->reference, $receipt->cardLast4, date('Y-m-d H:i:s')]);
            $this->db->commit();

            return $reference;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /** Cancels a traveller's own booking and frees its seats. */
    public function cancel(int $userId, string $reference): void
    {
        $booking = $this->findForUser($userId, $reference);
        if ($booking === null) {
            throw new BookingException('Booking not found.');
        }
        $this->db->beginTransaction();
        try {
            // Same lock order as book(): flight first, then booking.
            $this->db->prepare('SELECT id FROM flights WHERE id = ? FOR UPDATE')->execute([$booking['flight_id']]);
            $now = date('Y-m-d H:i:s');
            $query = $this->db->prepare(
                "UPDATE bookings b JOIN flights f ON f.id = b.flight_id
                 SET b.status = 'cancelled', b.cancelled_at = ?
                 WHERE b.id = ? AND b.status = 'confirmed' AND f.departs_at > ?"
            );
            $query->execute([$now, $booking['id'], $now]);
            if ($query->rowCount() !== 1) {
                throw new BookingException('This booking can no longer be cancelled.');
            }
            $this->db->prepare('UPDATE flights SET seats_booked = seats_booked - ? WHERE id = ?')->execute([$booking['seats'], $booking['flight_id']]);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** @return array<string, mixed>|null */
    public function findForUser(int $userId, string $reference): ?array
    {
        $query = $this->db->prepare(self::SELECT . 'WHERE b.user_id = ? AND b.reference = ?');
        $query->execute([$userId, $reference]);

        return $query->fetch() ?: null;
    }

    /** @return list<array<string, mixed>> */
    public function forUser(int $userId): array
    {
        $query = $this->db->prepare(self::SELECT . 'WHERE b.user_id = ? ORDER BY f.departs_at DESC');
        $query->execute([$userId]);

        return $query->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit = 100): array
    {
        $query = $this->db->prepare(self::SELECT . 'ORDER BY b.id DESC LIMIT ?');
        $query->bindValue(1, $limit, PDO::PARAM_INT);
        $query->execute();

        return $query->fetchAll();
    }

    /** @return array{bookings: int, seats: int, sales_cents: int, travellers: int} */
    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS bookings, COALESCE(SUM(seats), 0) AS seats, COALESCE(SUM(total_cents), 0) AS sales_cents,
                    (SELECT COUNT(*) FROM users WHERE role = 'traveller') AS travellers
             FROM bookings WHERE status = 'confirmed'"
        )->fetch();

        return array_map('intval', $row);
    }

    private function newReference(): string
    {
        $reference = '';
        for ($i = 0; $i < 8; $i++) {
            $reference .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
        }

        return $reference;
    }
}
