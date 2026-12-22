<?php

require dirname(__DIR__) . '/src/web.php';

$user = require_login();
$booking = bookings()->findForUser($user['id'], query('ref'));
if ($booking === null) {
    abort(404, 'We could not find this ticket in your bookings.');
}

page_header('Ticket ' . $booking['reference']);
?>
<section class="narrow">
    <article class="ticket">
        <header><span class="logo"><?= icon('plane') ?>Easy Travel</span><span class="status <?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span></header>
        <h1><?= e($booking['origin']) ?> <?= icon('plane') ?> <?= e($booking['destination']) ?></h1>
        <dl>
            <div><dt>Passenger</dt><dd><?= e($booking['passenger_name']) ?></dd></div>
            <div><dt>Seats</dt><dd><?= e($booking['seats']) ?></dd></div>
            <div><dt>Departure</dt><dd><?= e(when($booking['departs_at'])) ?></dd></div>
            <div><dt>Arrival</dt><dd><?= e(when($booking['arrives_at'])) ?></dd></div>
            <div><dt>Total paid</dt><dd><?= e(money($booking['total_cents'])) ?></dd></div>
            <div><dt>Card</dt><dd>ending <?= e($booking['card_last4']) ?></dd></div>
        </dl>
        <footer><span>Booking reference</span><strong><?= e($booking['reference']) ?></strong></footer>
    </article>
    <p class="muted center">Demonstration ticket, not valid for travel.</p>
    <p class="center no-print">
        <button class="button" type="button" data-print>Print or save as PDF</button>
        <a class="button outline" href="<?= e(url('bookings.php')) ?>">My bookings</a>
    </p>
</section>
<?php page_footer();
