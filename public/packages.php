<?php

require dirname(__DIR__) . '/src/web.php';

page_header('Destinations');
?>
<section class="page-title"><h1>Destinations</h1></section>
<section class="cards">
    <?php foreach (require dirname(__DIR__) . '/templates/destinations.php' as $destination) { require dirname(__DIR__) . '/templates/destination-card.php'; } ?>
</section>
<?php page_footer();
