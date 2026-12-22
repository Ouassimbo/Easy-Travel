<?php

require dirname(__DIR__, 2) . '/src/web.php';

require_admin();
$stats = bookings()->stats();
$latest = bookings()->latest();

page_header('Admin');
require dirname(__DIR__, 2) . '/templates/admin-nav.php';
?>
<section>
    <h1>Overview</h1>
    <ul class="stats">
        <li><?= icon('ticket') ?><strong><?= e($stats['bookings']) ?></strong>Confirmed bookings</li>
        <li><?= icon('plane') ?><strong><?= e($stats['seats']) ?></strong>Seats sold</li>
        <li><?= icon('users') ?><strong><?= e($stats['travellers']) ?></strong>Travellers</li>
        <li><?= icon('map') ?><strong><?= e(money($stats['sales_cents'])) ?></strong>Total sales</li>
    </ul>
    <h2>Latest bookings</h2>
    <?php if ($latest === []): ?><p class="empty">No booking yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Reference</th><th>Passenger</th><th>Account</th><th>Flight</th><th>Departure</th><th class="number">Seats</th><th class="number">Total</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($latest as $booking): ?>
            <tr>
                <td><?= e($booking['reference']) ?></td>
                <td><?= e($booking['passenger_name']) ?></td>
                <td><?= e($booking['user_email']) ?></td>
                <td><?= e($booking['origin']) ?> to <?= e($booking['destination']) ?></td>
                <td><?= e(when($booking['departs_at'], 'j M Y, H:i')) ?></td>
                <td class="number"><?= e($booking['seats']) ?></td>
                <td class="number"><?= e(money($booking['total_cents'])) ?></td>
                <td><span class="status <?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <?php endif ?>
</section>
<?php page_footer();
