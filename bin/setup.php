<?php

declare(strict_types=1);

// Creates the database, its tables and some demo flights. Safe to run again.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

use EasyTravel\Database;
use EasyTravel\Env;

require dirname(__DIR__) . '/src/bootstrap.php';

$name = Env::get('DB_NAME', 'easy_travel');
$db = Database::install($name);
echo "Database \"$name\" is ready.\n";

if ((int) $db->query('SELECT COUNT(*) FROM flights')->fetchColumn() > 0) {
    echo "Flights already exist, so no demo data was added.\n";
    exit;
}

// Origin, destination, departure time, minutes in the air, price in MAD.
$routes = [
    ['Casablanca', 'Paris', '07:30', 185, 1290],
    ['Casablanca', 'London', '10:15', 210, 1540],
    ['Casablanca', 'Istanbul', '14:40', 290, 2380],
    ['Marrakech', 'Paris', '12:05', 200, 1120],
    ['Marrakech', 'London', '18:20', 220, 1350],
    ['Rabat', 'Paris', '09:00', 175, 1410],
    ['Tangier', 'Madrid', '16:10', 85, 760],
    ['Paris', 'Casablanca', '13:20', 190, 1310],
    ['London', 'Marrakech', '08:50', 225, 1390],
    ['Paris', 'Marrakech', '19:35', 205, 1180],
];
$insert = $db->prepare('INSERT INTO flights (origin, destination, departs_at, arrives_at, price_cents, seats_total) VALUES (?, ?, ?, ?, ?, ?)');
$count = 0;
for ($day = 1; $day <= 30; $day++) {
    foreach ($routes as $i => [$from, $to, $time, $minutes, $price]) {
        if (($day + $i) % 2 === 0) {
            continue;
        }
        $departs = new DateTimeImmutable("today +$day days $time");
        // Small, repeatable price differences from one day to the next.
        $cents = ($price + ($day * 37 + $i * 53) % 240) * 100;
        $insert->execute([$from, $to, $departs->format('Y-m-d H:i:s'), $departs->modify("+$minutes minutes")->format('Y-m-d H:i:s'), $cents, 40 + $i * 6]);
        $count++;
    }
}
echo "$count demo flights added for the next 30 days.\n";
