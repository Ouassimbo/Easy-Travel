<?php

declare(strict_types=1);

use EasyTravel\BookingException;
use EasyTravel\Payment\PaymentDeclined;
use EasyTravel\Payment\SandboxGateway;
use EasyTravel\Tests\DatabaseTestCase;

final class BookingsTest extends DatabaseTestCase
{
    public function testBookingTakesSeatsAndKeepsOnlyTheLastFourDigits(): void
    {
        $user = $this->user();
        $flight = $this->flight();
        $reference = $this->bookings()->book($user, $flight, self::form(2));

        $booking = $this->bookings()->findForUser($user, $reference);
        self::assertSame(240100, $booking['total_cents']);
        self::assertSame(2, $this->seatsBooked($flight));
        self::assertStringNotContainsString(SandboxGateway::APPROVED, json_encode($booking));
    }

    public function testCannotBookMoreSeatsThanAreLeft(): void
    {
        $user = $this->user();
        $flight = $this->flight();
        $this->bookings()->book($user, $flight, self::form(2));
        try {
            $this->bookings()->book($user, $flight, self::form(2));
            self::fail('Expected the booking to be refused.');
        } catch (BookingException) {
            self::assertSame(2, $this->seatsBooked($flight));
        }
    }

    public function testDeclinedCardLeavesNoTrace(): void
    {
        $user = $this->user();
        $flight = $this->flight();
        try {
            $this->bookings()->book($user, $flight, self::form(1, SandboxGateway::DECLINED));
            self::fail('Expected the card to be declined.');
        } catch (PaymentDeclined) {
            self::assertSame(0, $this->seatsBooked($flight));
            self::assertSame([], $this->bookings()->forUser($user));
        }
    }

    public function testSendingTheSameFormTwiceBooksOnce(): void
    {
        $user = $this->user();
        $flight = $this->flight();
        $form = self::form();
        $first = $this->bookings()->book($user, $flight, $form);
        self::assertSame($first, $this->bookings()->book($user, $flight, $form));
        self::assertSame(1, $this->seatsBooked($flight));
    }

    public function testCannotBookAFlightThatHasLeft(): void
    {
        $flight = $this->flight(['departs_at' => '2020-01-01T10:00', 'arrives_at' => '2020-01-01T12:00']);
        $this->expectException(BookingException::class);
        $this->bookings()->book($this->user(), $flight, self::form());
    }

    public function testCancellingFreesSeatsOnlyOnce(): void
    {
        $user = $this->user();
        $flight = $this->flight();
        $reference = $this->bookings()->book($user, $flight, self::form(2));
        $this->bookings()->cancel($user, $reference);
        self::assertSame(0, $this->seatsBooked($flight));
        $this->expectException(BookingException::class);
        $this->bookings()->cancel($user, $reference);
    }

    public function testATravellerCannotSeeOrCancelSomeoneElsesBooking(): void
    {
        $reference = $this->bookings()->book($this->user(), $this->flight(), self::form());
        $stranger = $this->user('omar@example.com');
        self::assertNull($this->bookings()->findForUser($stranger, $reference));
        $this->expectException(BookingException::class);
        $this->bookings()->cancel($stranger, $reference);
    }

    public function testSimultaneousBookingsNeverOversell(): void
    {
        $user = $this->user();
        $flight = $this->flight(['seats_total' => '3']);
        $command = [PHP_BINARY, dirname(__DIR__) . '/support/book_once.php', (string) $user, (string) $flight, (string) (microtime(true) + 1)];
        $children = [];
        for ($i = 0; $i < 8; $i++) {
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $children[] = [$process, $pipes];
        }
        $results = [];
        foreach ($children as [$process, $pipes]) {
            $results[] = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
            proc_close($process);
        }
        $counts = array_count_values($results);
        ksort($counts);
        self::assertSame(['booked' => 3, 'full' => 5], $counts);
        self::assertSame(3, $this->seatsBooked($flight));
    }
}
