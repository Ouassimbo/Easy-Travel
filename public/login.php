<?php

use EasyTravel\TooManyAttempts;

require dirname(__DIR__) . '/src/web.php';

if (current_user() !== null) {
    redirect('bookings.php');
}
$error = '';
if (is_post()) {
    check_csrf();
    try {
        $user = accounts()->authenticate(posted('email'), posted('password'), $_SERVER['REMOTE_ADDR']);
        if ($user !== null) {
            $next = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            log_in($user['id']);
            redirect($next);
        }
        $error = 'Wrong email or password.';
    } catch (TooManyAttempts $e) {
        http_response_code(429);
        $error = $e->getMessage();
    }
}

page_header('Sign in');
?>
<section class="narrow panel">
    <h1>Sign in</h1>
    <?php if ($error !== ''): ?><p class="flash error" role="alert"><?= e($error) ?></p><?php endif ?>
    <form method="post">
        <?= csrf_field() ?>
        <?= field('email', 'Email', posted('email'), [], ['type' => 'email', 'autocomplete' => 'email']) ?>
        <?= field('password', 'Password', '', [], ['type' => 'password', 'autocomplete' => 'current-password']) ?>
        <button class="button">Sign in</button>
    </form>
    <p>New here? <a href="<?= e(url('signup.php')) ?>">Create an account</a></p>
</section>
<?php page_footer();
