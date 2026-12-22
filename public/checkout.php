<?php

use EasyTravel\BookingException;
use EasyTravel\Bookings;
use EasyTravel\Database;
use EasyTravel\Flights;
use EasyTravel\Payment\PaymentDeclined;
use EasyTravel\Payment\SandboxGateway;
use EasyTravel\ValidationException;

require dirname(__DIR__) . '/src/web.php';

$flight = (new Flights(Database::connection()))->find((int) query('flight'));
if ($flight === null) {
    abort(404, 'This flight does not exist.');
}
$user = require_login();
$errors = [];
$error = '';
if (is_post()) {
    check_csrf();
    try {
        $reference = bookings()->book($user['id'], $flight['id'], $_POST);
        flash('Your booking is confirmed.');
        redirect("ticket.php?ref=$reference");
    } catch (ValidationException $e) {
        $errors = $e->errors;
        $error = $errors['idempotency_key'] ?? '';
    } catch (BookingException | PaymentDeclined $e) {
        $error = $e->getMessage();
    }
}
$seats = max(1, min(Bookings::MAX_SEATS, (int) (posted('seats') ?: query('seats'))));

page_header('Book a flight');
?>
<section class="page-title"><h1><?= e($flight['origin']) ?> to <?= e($flight['destination']) ?></h1></section>
<section class="checkout">
    <form method="post" class="panel">
        <?= csrf_field() ?>
        <input type="hidden" name="idempotency_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
        <?php if ($error !== ''): ?><p class="flash error" role="alert"><?= e($error) ?></p><?php endif ?>
        <h2>Traveller</h2>
        <?= field('passenger_name', 'Passenger name', posted('passenger_name') ?: $user['name'], $errors, ['maxlength' => 80, 'autocomplete' => 'name']) ?>
        <?= field('seats', 'Seats', (string) $seats, $errors, ['type' => 'number', 'min' => 1, 'max' => Bookings::MAX_SEATS, 'data-price' => $flight['price_cents']]) ?>
        <h2>Payment (demo)</h2>
        <p class="flash info">Do not enter a real card. Use the test card <code><?= e(trim(chunk_split(SandboxGateway::APPROVED, 4, " "))) ?></code>, any future date and any 3 digits.</p>
        <label class="field"><span>Card number</span><input name="card[number]" inputmode="numeric" autocomplete="off" required></label>
        <div class="row">
            <label class="field"><span>Month</span><select name="card[month]"><?php for ($m = 1; $m <= 12; $m++): ?><option><?= sprintf('%02d', $m) ?></option><?php endfor ?></select></label>
            <label class="field"><span>Year</span><select name="card[year]"><?php for ($y = 1; $y <= 10; $y++): ?><option><?= (int) date('Y') + $y ?></option><?php endfor ?></select></label>
            <label class="field"><span>Security code</span><input name="card[cvc]" inputmode="numeric" maxlength="3" autocomplete="off" required></label>
        </div>
        <button class="button">Pay and book</button>
    </form>
    <aside class="panel">
        <h2>Your flight</h2>
        <dl>
            <dt>Departure</dt><dd><?= e(when($flight['departs_at'])) ?></dd>
            <dt>Arrival</dt><dd><?= e(when($flight['arrives_at'])) ?></dd>
            <dt>Price per person</dt><dd><?= e(money($flight['price_cents'])) ?></dd>
            <dt>Total</dt><dd class="total" id="total"><?= e(money($flight['price_cents'] * $seats)) ?></dd>
        </dl>
    </aside>
</section>
<?php page_footer();
