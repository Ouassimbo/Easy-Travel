<?php /** @var array{string, string, string, string} $destination */ [$file, $name, $country, $text] = $destination; ?>
<article class="card">
    <?= photo($file, "$name, $country") ?>
    <div>
        <h3><?= e($name) ?></h3>
        <p class="muted"><?= e($country) ?></p>
        <p><?= e($text) ?></p>
        <a href="<?= e(url('trip-request.php?destination=' . rawurlencode($name))) ?>">Plan this trip<span class="sr-only"> to <?= e($name) ?></span></a>
    </div>
</article>
