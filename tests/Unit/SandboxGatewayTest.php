<?php

declare(strict_types=1);

use EasyTravel\Payment\PaymentDeclined;
use EasyTravel\Payment\SandboxGateway;
use PHPUnit\Framework\TestCase;

final class SandboxGatewayTest extends TestCase
{
    /** @param array<string, string> $changes */
    private static function card(array $changes = []): array
    {
        return $changes + ['number' => '4242 4242 4242 4242', 'month' => date('m'), 'year' => date('Y'), 'cvc' => '123'];
    }

    public function testApprovesTheTestCardUntilTheEndOfItsMonth(): void
    {
        self::assertSame('4242', (new SandboxGateway())->charge(1000, self::card())->cardLast4);
    }

    /** @dataProvider refusedCards */
    public function testRefuses(array $changes): void
    {
        $this->expectException(PaymentDeclined::class);
        (new SandboxGateway())->charge(1000, self::card($changes));
    }

    public static function refusedCards(): array
    {
        return [
            'declined test card' => [['number' => SandboxGateway::DECLINED]],
            'any card that is not a test card' => [['number' => '5555555555554444']],
            'expired' => [['year' => '2020']],
            'month out of range' => [['month' => '13']],
            'short security code' => [['cvc' => '12']],
        ];
    }
}
