<?php

require dirname(__DIR__) . '/src/web.php';

page_header('About');
?>
<section class="page-title"><h1>About Easy Travel</h1></section>
<section class="split">
    <?= photo('about.jpg', 'Traveller reading a map on a country road') ?>
    <div>
        <h2>Booking a flight should be simple</h2>
        <p>Easy Travel lets travellers search flights, book seats and keep their tickets in one place. Travel agencies manage their flights and follow bookings from a dashboard.</p>
        <p>It is a personal project, written in PHP and MySQL without a framework. The flights are fictional and payments are simulated.</p>
        <a class="button" href="<?= e(url('search.php')) ?>">Find a flight</a>
    </div>
</section>
<?php page_footer();
