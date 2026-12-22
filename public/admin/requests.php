<?php

use EasyTravel\Database;
use EasyTravel\TripRequests;

require dirname(__DIR__, 2) . '/src/web.php';

require_admin();
$requests = (new TripRequests(Database::connection()))->latest();

page_header('Trip requests');
require dirname(__DIR__, 2) . '/templates/admin-nav.php';
?>
<section>
    <h1>Trip requests</h1>
    <?php if ($requests === []): ?><p class="empty">No request yet.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Received</th><th>Name</th><th>Email</th><th>Phone</th><th>Destination</th><th>Dates</th><th class="number">Guests</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $request): ?>
            <tr>
                <td><?= e(when($request['created_at'], 'j M Y')) ?></td>
                <td><?= e($request['name']) ?></td>
                <td><a href="mailto:<?= e($request['email']) ?>"><?= e($request['email']) ?></a></td>
                <td><?= e($request['phone']) ?></td>
                <td><?= e($request['destination']) ?></td>
                <td><?= e(when($request['arrival_date'], 'j M Y')) ?> – <?= e(when($request['leaving_date'], 'j M Y')) ?></td>
                <td class="number"><?= e($request['guests']) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <?php endif ?>
</section>
<?php page_footer();
