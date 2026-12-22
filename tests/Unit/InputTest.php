<?php

declare(strict_types=1);

use EasyTravel\Input;
use EasyTravel\ValidationException;
use PHPUnit\Framework\TestCase;

final class InputTest extends TestCase
{
    public function testPricesBecomeExactCents(): void
    {
        $input = new Input(['a' => '1250', 'b' => '19.99', 'c' => '0,5']);
        self::assertSame(125000, $input->price('a', 'A'));
        self::assertSame(1999, $input->price('b', 'B'));
        self::assertSame(50, $input->price('c', 'C'));
        $input->validate();
    }

    public function testImpossibleDateIsRejected(): void
    {
        $input = new Input(['day' => '2026-02-31']);
        $input->date('day', 'Day');
        $this->expectException(ValidationException::class);
        $input->validate();
    }

    public function testEveryErrorIsReportedAtOnce(): void
    {
        $input = new Input(['email' => 'nope', 'seats' => '12', 'name' => ['array']]);
        $input->email('email');
        $input->integer('seats', 'Seats', 1, 9);
        $input->text('name', 'Name');
        try {
            $input->validate();
            self::fail('Expected a validation error.');
        } catch (ValidationException $e) {
            self::assertSame(['email', 'seats', 'name'], array_keys($e->errors));
        }
    }
}
