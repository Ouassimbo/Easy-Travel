<?php

declare(strict_types=1);

namespace EasyTravel;

use DateTimeImmutable;

/** Collects typed fields from a request, and every error along the way. */
final class Input
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @param array<string, mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function text(string $field, string $label, int $min = 1, int $max = 80): string
    {
        $value = $this->raw($field);
        $length = mb_strlen($value);
        if ($length < $min || $length > $max) {
            $this->errors[$field] = $length === 0
                ? "$label is required."
                : "$label must be between $min and $max characters.";
        }

        return $value;
    }

    public function email(string $field): string
    {
        $value = mb_strtolower($this->raw($field));
        if (strlen($value) > 190 || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = 'Enter a valid email address.';
        }

        return $value;
    }

    public function integer(string $field, string $label, int $min, int $max): int
    {
        $value = filter_var($this->raw($field), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($value === false) {
            $this->errors[$field] = "$label must be a whole number from $min to $max.";

            return $min;
        }

        return $value;
    }

    /** Parses "1250" or "1250.50" into cents without going through a float. */
    public function price(string $field, string $label): int
    {
        if (!preg_match('/^(\d{1,6})(?:[.,](\d{1,2}))?$/', $this->raw($field), $m)) {
            $this->errors[$field] = "$label must be an amount such as 1250 or 1250.50.";

            return 0;
        }
        $cents = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
        if ($cents === 0) {
            $this->errors[$field] = "$label must be more than zero.";
        }

        return $cents;
    }

    public function date(string $field, string $label, string $format = 'Y-m-d'): DateTimeImmutable
    {
        $raw = $this->raw($field);
        $value = DateTimeImmutable::createFromFormat('!' . $format, $raw);
        // The round trip rejects dates PHP would silently shift, such as 31 February.
        if ($value === false || $value->format($format) !== $raw) {
            $this->errors[$field] = "$label is not a valid date.";

            return new DateTimeImmutable();
        }

        return $value;
    }

    public function check(bool $valid, string $field, string $message): void
    {
        if (!$valid) {
            $this->errors[$field] ??= $message;
        }
    }

    public function validate(): void
    {
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }
    }

    private function raw(string $field): string
    {
        $value = $this->data[$field] ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
