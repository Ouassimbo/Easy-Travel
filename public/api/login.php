<?php

// Used by the Android app. Answers "success" or "failure" in plain text.

use EasyTravel\TooManyAttempts;

require dirname(__DIR__, 2) . '/src/web.php';

header('Content-Type: text/plain; charset=UTF-8');
try {
    $user = is_post() ? accounts()->authenticate(posted('email'), posted('password'), $_SERVER['REMOTE_ADDR']) : null;
    echo $user === null ? 'failure' : 'success';
} catch (TooManyAttempts) {
    http_response_code(429);
    echo 'failure';
}
