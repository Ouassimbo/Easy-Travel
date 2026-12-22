<?php
/** @var string $title @var string $page @var array|null $user @var array $messages */
$link = static fn (string $file, string $label): string => '<a href="' . e(url($file)) . '"' . ($page === $file ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Easy Travel</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(url('css/app.css')) ?>">
    <script src="<?= e(url('js/app.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <a class="logo" href="<?= e(url()) ?>"><?= icon('plane') ?>Easy Travel</a>
    <button class="menu-button" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu">
        <?= $link('search.php', 'Flights') ?>
        <?= $link('packages.php', 'Destinations') ?>
        <?= $link('trip-request.php', 'Plan a trip') ?>
        <?= $link('about.php', 'About') ?>
        <?php if ($user === null): ?>
            <a class="button light" href="<?= e(url('login.php')) ?>">Sign in</a>
        <?php else: ?>
            <?= $link('bookings.php', 'My bookings') ?>
            <?php if ($user['role'] === 'admin'): ?><a href="<?= e(url('admin/')) ?>">Admin</a><?php endif ?>
            <form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="button light">Log out</button></form>
        <?php endif ?>
    </nav>
</header>
<main>
<?php foreach ($messages as [$type, $message]): ?>
    <p class="flash <?= e($type) ?>" role="status"><?= e($message) ?></p>
<?php endforeach ?>
