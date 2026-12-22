<?php

use EasyTravel\ValidationException;

require dirname(__DIR__) . '/src/web.php';

if (current_user() !== null) {
    redirect('bookings.php');
}
$errors = [];
if (is_post()) {
    check_csrf();
    try {
        $id = accounts()->register($_POST);
        $next = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        log_in($id);
        flash('Welcome! Your account is ready.');
        redirect($next);
    } catch (ValidationException $e) {
        $errors = $e->errors;
    }
}

page_header('Create an account');
?>
<section class="narrow panel">
    <h1>Create an account</h1>
    <form method="post">
        <?= csrf_field() ?>
        <?= field('name', 'Name', posted('name'), $errors, ['autocomplete' => 'name', 'maxlength' => 80]) ?>
        <?= field('email', 'Email', posted('email'), $errors, ['type' => 'email', 'autocomplete' => 'email']) ?>
        <?= field('password', 'Password (8 characters or more)', '', $errors, ['type' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password']) ?>
        <?= field('password_confirm', 'Repeat the password', '', $errors, ['type' => 'password', 'autocomplete' => 'new-password']) ?>
        <button class="button">Create account</button>
    </form>
    <p>Already registered? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
</section>
<?php page_footer();
