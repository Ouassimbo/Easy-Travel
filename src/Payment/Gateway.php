<?php

declare(strict_types=1);

namespace EasyTravel\Payment;

interface Gateway
{
    /**
     * @param array<string, mixed> $card
     * @throws PaymentDeclined
     */
    public function charge(int $amountCents, array $card): Receipt;
}
