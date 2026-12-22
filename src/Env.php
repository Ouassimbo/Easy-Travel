<?php

declare(strict_types=1);

namespace EasyTravel;

/** Reads settings from real environment variables first, then from .env. */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            self::$values[trim($name)] = trim(trim($value), '"\'');
        }
    }

    public static function get(string $name, string $default = ''): string
    {
        $real = getenv($name);

        return $real !== false ? $real : (self::$values[$name] ?? $default);
    }
}
