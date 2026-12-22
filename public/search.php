<?php

use EasyTravel\Bookings;
use EasyTravel\Database;
use EasyTravel\Flights;

require dirname(__DIR__) . '/src/web.php';

$day = DateTimeImmutable::createFromFormat('!Y-m-d', query('date')) ?: null;
$seats = max(1, min(Bookings::MAX_SEATS, (int) query('seats')));
$sort = query('sort') === 'price' ? 'price' : 'time';
$flights = (new Flights(Database::connection()))->search(query('from'), query('to'), $day, $seats, $sort);
$sortLink = static fn (string $value): string => url('search.php?' . http_build_query([
    'from' => query('from'), 'to' => query('to'), 'date' => query('date'), 'seats' => $seats, 'sort' => $value,
]));

page_header('Flights');
?>
<section class="page-title"><h1>Flights</h1></section>
<?php require dirname(__DIR__) . '/templates/search-form.php' ?>
<section>
    <?php if ($flights === []): ?>
        <div class="empty">
            <h2>No flight found</h2>
            <p>Try another date, or leave the date empty to see every upcoming flight.</p>
        </div>
    <?php else: ?>
        <div class="results-bar">
            <p><?= count($flights) === 50 ? 'First 50 flights' : count($flights) . ' flight' . (count($flights) > 1 ? 's' : '') ?>. All times are Morocco time.</p>
            <p>Sort by <a href="<?= e($sortLink('time')) ?>"<?= $sort === 'time' ? ' aria-current="true"' : '' ?>>departure</a>
               <a href="<?= e($sortLink('price')) ?>"<?= $sort === 'price' ? ' aria-current="true"' : '' ?>>price</a></p>
        </div>
        <ul class="flights">
            <?php foreach ($flights as $flight): $left = $flight['seats_total'] - $flight['seats_booked']; ?>
                <li>
                    <div>
                        <strong><?= e($flight['origin']) ?> to <?= e($flight['destination']) ?></strong>
                        <span class="muted"><?= e(when($flight['departs_at'], 'D j M Y')) ?></span>
                    </div>
                    <div>
                        <strong><?= e(when($flight['departs_at'], 'H:i')) ?> – <?= e(when($flight['arrives_at'], 'H:i')) ?></strong>
                        <span class="muted"><?= e(duration($flight['departs_at'], $flight['arrives_at'])) ?>, direct</span>
                    </div>
                    <div>
                        <strong><?= e(money($flight['price_cents'])) ?></strong>
                        <span class="<?= $left < 10 ? 'warning' : 'muted' ?>"><?= $left < 10 ? "Only $left left" : 'per person' ?></span>
                    </div>
                    <a class="button" href="<?= e(url("checkout.php?flight={$flight['id']}&seats=$seats")) ?>">Book<span class="sr-only"> <?= e("{$flight['origin']} to {$flight['destination']}") ?></span></a>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<?php page_footer();
