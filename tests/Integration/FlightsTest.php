<?php

declare(strict_types=1);

use EasyTravel\BookingException;
use EasyTravel\Flights;
use EasyTravel\Tests\DatabaseTestCase;
use EasyTravel\ValidationException;

final class FlightsTest extends DatabaseTestCase
{
    public function testSearchFiltersByCityDayAndSeats(): void
    {
        $id = $this->flight();
        $this->flight(['destination' => 'London']);
        $flights = new Flights($this->db);
        $day = new DateTimeImmutable('today +3 days');

        self::assertSame([$id], array_column($flights->search('casablanca', 'PARIS', $day), 'id'));
        self::assertCount(2, $flights->search('', '', null));
        self::assertSame([], $flights->search('Casablanca', 'Paris', $day->modify('+1 day')));
        self::assertSame([], $flights->search('Casablanca', 'Paris', $day, 4));
    }

    public function testSearchTreatsSqlAsPlainText(): void
    {
        $this->flight();
        self::assertSame([], (new Flights($this->db))->search("' OR 1=1 -- ", '', null));
    }

    public function testArrivalMustFollowDeparture(): void
    {
        $this->expectException(ValidationException::class);
        $this->flight(['arrives_at' => date('Y-m-d\T09:00', strtotime('+3 days'))]);
    }

    public function testCannotShrinkOrDeleteAFlightWithBookings(): void
    {
        $id = $this->flight();
        $this->bookings()->book($this->user(), $id, self::form(2));
        $flights = new Flights($this->db);
        try {
            $flights->update($id, [
                'origin' => 'Casablanca', 'destination' => 'Paris', 'price' => '900', 'seats_total' => '1',
                'departs_at' => date('Y-m-d\T10:00', strtotime('+3 days')), 'arrives_at' => date('Y-m-d\T13:00', strtotime('+3 days')),
            ]);
            self::fail('Expected the update to be refused.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('seats_total', $e->errors);
        }
        $this->expectException(BookingException::class);
        $flights->delete($id);
    }
}
