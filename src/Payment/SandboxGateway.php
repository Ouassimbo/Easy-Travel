<?php

declare(strict_types=1);

namespace EasyTravel\Payment;

use DateTimeImmutable;

/**
 * Simulates a payment provider. It only accepts well-known test numbers, so a
 * real card typed by mistake is refused and never used or stored.
 */
final class SandboxGateway implements Gateway
{
    public const APPROVED = '4242424242424242';
    public const DECLINED = '4000000000000002';

    public function charge(int $amountCents, array $card): Receipt
    {
        $number = preg_replace('/\D/', '', self::field($card, 'number'));
        if ($number === self::DECLINED) {
            throw new PaymentDeclined('The card was declined. No seat was booked.');
        }
        if ($number !== self::APPROVED) {
            throw new PaymentDeclined('This demo only accepts test cards. Do not enter a real card.');
        }
        $month = filter_var(ltrim(self::field($card, 'month'), '0'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
        $year = filter_var(self::field($card, 'year'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);
        if ($month === false || $year === false || new DateTimeImmutable(sprintf('%d-%02d-01 +1 month', $year, $month)) <= new DateTimeImmutable()) {
            throw new PaymentDeclined('The card has expired or its date is not valid.');
        }
        if (!preg_match('/^\d{3}$/', self::field($card, 'cvc'))) {
            throw new PaymentDeclined('The security code must have 3 digits.');
        }

        return new Receipt('sandbox_' . bin2hex(random_bytes(12)), substr($number, -4));
    }

    /** @param array<string, mixed> $card */
    private static function field(array $card, string $name): string
    {
        return is_scalar($card[$name] ?? null) ? trim((string) $card[$name]) : '';
    }
}
