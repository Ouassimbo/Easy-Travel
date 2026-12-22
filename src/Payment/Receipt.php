<?php

declare(strict_types=1);

namespace EasyTravel\Payment;

final class Receipt
{
    public function __construct(
        public readonly string $reference,
        public readonly string $cardLast4,
    ) {
    }
}
