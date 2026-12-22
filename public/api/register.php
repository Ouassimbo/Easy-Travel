<?php

// Used by the Android app. Answers "success" or "failure" in plain text.

use EasyTravel\ValidationException;

require dirname(__DIR__, 2) . '/src/web.php';

header('Content-Type: text/plain; charset=UTF-8');
try {
    if (!is_post()) {
        throw new ValidationException(['method' => 'POST required.']);
    }
    accounts()->register([
        'name' => posted('username'),
        'email' => posted('email'),
        'password' => posted('password'),
        'password_confirm' => posted('password'),
    ]);
    echo 'success';
} catch (ValidationException) {
    echo 'failure';
}
