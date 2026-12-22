<?php

require dirname(__DIR__) . '/src/web.php';

if (is_post()) {
    check_csrf();
    $_SESSION = [];
    session_regenerate_id(true);
    flash('You are signed out.', 'info');
}
redirect('');
