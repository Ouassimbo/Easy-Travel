<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'EasyTravel\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

EasyTravel\Env::load(dirname(__DIR__) . '/.env');
date_default_timezone_set(EasyTravel\Env::get('APP_TIMEZONE', 'Africa/Casablanca'));
