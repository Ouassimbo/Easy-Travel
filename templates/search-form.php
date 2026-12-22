<?php
use EasyTravel\Bookings;
use EasyTravel\Database;
use EasyTravel\Flights;

$cities = (new Flights(Database::connection()))->cities();
?>
<form class="search-form" action="<?= e(url('search.php')) ?>" method="get">
    <?= field('from', 'Departure city', query('from'), [], ['list' => 'cities', 'placeholder' => 'Casablanca', 'required' => '']) ?>
    <?= field('to', 'Arrival city', query('to'), [], ['list' => 'cities', 'placeholder' => 'Paris', 'required' => '']) ?>
    <?= field('date', 'Date', query('date'), [], ['type' => 'date', 'min' => date('Y-m-d'), 'required' => '']) ?>
    <?= field('seats', 'Travellers', query('seats') ?: '1', [], ['type' => 'number', 'min' => 1, 'max' => Bookings::MAX_SEATS]) ?>
    <button class="button">Find flights</button>
    <datalist id="cities"><?php foreach ($cities as $city): ?><option value="<?= e($city) ?>"></option><?php endforeach ?></datalist>
</form>
