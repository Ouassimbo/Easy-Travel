<?php

use EasyTravel\BookingException;

require dirname(__DIR__) . '/src/web.php';

$user = require_login();
if (is_post()) {
    check_csrf();
    try {
        bookings()->cancel($user['id'], posted('reference'));
        flash('Your booking is cancelled and the seats are free again.');
    } catch (BookingException $e) {
        flash($e->getMessage(), 'error');
    }
    redirect('bookings.php');
}
$list = bookings()->forUser($user['id']);

page_header('My bookings');
?>
<section class="page-title"><h1>My bookings</h1></section>
<section>
    <?php if ($list === []): ?>
        <div class="empty"><h2>No booking yet</h2><p><a class="button" href="<?= e(url('search.php')) ?>">Find a flight</a></p></div>
    <?php else: ?>
        <ul class="flights">
            <?php foreach ($list as $booking): ?>
                <li>
                    <div><strong><?= e($booking['origin']) ?> to <?= e($booking['destination']) ?></strong><span class="muted"><?= e(when($booking['departs_at'])) ?></span></div>
                    <div><strong><?= e($booking['reference']) ?></strong><span class="muted"><?= e($booking['seats']) ?> seat<?= $booking['seats'] > 1 ? 's' : '' ?>, <?= e(money($booking['total_cents'])) ?></span></div>
                    <div><span class="status <?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span></div>
                    <div class="actions">
                        <a class="button" href="<?= e(url("ticket.php?ref={$booking['reference']}")) ?>">Ticket</a>
                        <?php if ($booking['status'] === 'confirmed' && $booking['departs_at'] > date('Y-m-d H:i:s')): ?>
                            <form method="post" data-confirm="Cancel booking <?= e($booking['reference']) ?>?"><?= csrf_field() ?><input type="hidden" name="reference" value="<?= e($booking['reference']) ?>"><button class="button outline">Cancel</button></form>
                        <?php endif ?>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<?php page_footer();
