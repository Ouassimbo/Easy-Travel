<?php

declare(strict_types=1);

namespace EasyTravel;

/** Input the visitor can correct. Messages are safe to display. */
final class ValidationException extends \RuntimeException
{
    /** @param array<string, string> $errors field name => message */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}
