<?php

use EasyTravel\Database;
use EasyTravel\TripRequests;
use EasyTravel\ValidationException;

require dirname(__DIR__) . '/src/web.php';

$errors = [];
if (is_post()) {
    check_csrf();
    try {
        (new TripRequests(Database::connection()))->submit($_POST);
        flash('Thank you! Your request has been sent.');
        redirect('trip-request.php');
    } catch (ValidationException $e) {
        $errors = $e->errors;
    }
}
$user = current_user();
$today = date('Y-m-d');

page_header('Plan a trip');
?>
<section class="page-title"><h1>Plan a trip</h1></section>
<section class="narrow panel">
    <p>Tell us where you want to go. Your request reaches the agency's dashboard.</p>
    <form method="post">
        <?= csrf_field() ?>
        <?= field('name', 'Name', posted('name') ?: ($user['name'] ?? ''), $errors, ['autocomplete' => 'name', 'maxlength' => 80]) ?>
        <?= field('email', 'Email', posted('email') ?: ($user['email'] ?? ''), $errors, ['type' => 'email', 'autocomplete' => 'email']) ?>
        <?= field('phone', 'Phone', posted('phone'), $errors, ['type' => 'tel', 'autocomplete' => 'tel']) ?>
        <?= field('destination', 'Destination', posted('destination') ?: query('destination'), $errors, ['maxlength' => 80]) ?>
        <div class="row">
            <?= field('arrival_date', 'Arrival', posted('arrival_date'), $errors, ['type' => 'date', 'min' => $today]) ?>
            <?= field('leaving_date', 'Leaving', posted('leaving_date'), $errors, ['type' => 'date', 'min' => $today]) ?>
            <?= field('guests', 'Guests', posted('guests') ?: '2', $errors, ['type' => 'number', 'min' => 1, 'max' => 50]) ?>
        </div>
        <button class="button">Send request</button>
    </form>
</section>
<?php page_footer();
