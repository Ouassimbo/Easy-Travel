<nav class="tabs" aria-label="Admin">
    <?php foreach (['' => 'Overview', 'flights.php' => 'Flights', 'requests.php' => 'Trip requests'] as $file => $label): ?>
        <a href="<?= e(url("admin/$file")) ?>"<?= basename($_SERVER['SCRIPT_NAME']) === ($file ?: 'index.php') ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach ?>
</nav>
