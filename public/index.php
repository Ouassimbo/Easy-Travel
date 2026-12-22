<?php

require dirname(__DIR__) . '/src/web.php';

$destinations = require dirname(__DIR__) . '/templates/destinations.php';
$featured = [$destinations[6], $destinations[10], $destinations[5]];
$services = [['compass', 'Adventure'], ['map', 'Tour guide'], ['mountain', 'Trekking'], ['fire', 'Camp fire'], ['car', 'Off road'], ['tent', 'Camping']];

page_header('Book your next flight');
?>
<section class="hero">
    <div>
        <h1>Find your next flight</h1>
        <p>Compare flights from Morocco and back, choose your seats and get your ticket in a few minutes.</p>
    </div>
</section>
<?php require dirname(__DIR__) . '/templates/search-form.php' ?>

<section>
    <h2>Our services</h2>
    <ul class="services">
        <?php foreach ($services as [$icon, $label]): ?><li><?= icon($icon) . e($label) ?></li><?php endforeach ?>
    </ul>
</section>

<section class="split">
    <div>
        <video id="tour" src="<?= e(url('images/about-vid-2.mp4')) ?>" muted loop playsinline controls preload="metadata"></video>
        <div class="video-choice">
            <?php foreach ([2, 1, 3] as $i => $number): ?>
                <button type="button" data-video="<?= e(url("images/about-vid-$number.mp4")) ?>">Video <?= $i + 1 ?></button>
            <?php endforeach ?>
        </div>
    </div>
    <div>
        <h2>Made for travel lovers</h2>
        <p>Easy Travel brings search, booking and tickets together in one place. No hidden steps: the price you see in the results is the price you pay.</p>
        <a class="button outline" href="<?= e(url('about.php')) ?>">Read more</a>
    </div>
</section>

<section class="tinted">
    <h2>Destinations we love</h2>
    <div class="cards">
        <?php foreach ($featured as $destination) { require dirname(__DIR__) . '/templates/destination-card.php'; } ?>
    </div>
    <p class="center"><a class="button outline" href="<?= e(url('packages.php')) ?>">See all destinations</a></p>
</section>
<?php page_footer();
