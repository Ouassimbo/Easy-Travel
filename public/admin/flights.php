<?php

use EasyTravel\BookingException;
use EasyTravel\Database;
use EasyTravel\Flights;
use EasyTravel\ValidationException;

require dirname(__DIR__, 2) . '/src/web.php';

require_admin();
$flights = new Flights(Database::connection());
$editing = query('edit') === '' ? null : $flights->find((int) query('edit'));
$errors = [];
if (is_post()) {
    check_csrf();
    try {
        if (posted('action') === 'delete') {
            $flights->delete((int) posted('id'));
            flash('Flight deleted.');
        } elseif ($editing !== null) {
            $flights->update($editing['id'], $_POST);
            flash('Flight updated.');
        } else {
            $flights->create($_POST);
            flash('Flight added.');
        }
        redirect('admin/flights.php');
    } catch (ValidationException $e) {
        $errors = $e->errors;
    } catch (BookingException $e) {
        flash($e->getMessage(), 'error');
        redirect('admin/flights.php');
    }
}
$values = $errors !== [] ? array_map(static fn ($v) => is_string($v) ? $v : '', $_POST) : ($editing === null ? [] : [
    'origin' => $editing['origin'],
    'destination' => $editing['destination'],
    'departs_at' => when($editing['departs_at'], 'Y-m-d\TH:i'),
    'arrives_at' => when($editing['arrives_at'], 'Y-m-d\TH:i'),
    'price' => sprintf('%d.%02d', intdiv($editing['price_cents'], 100), $editing['price_cents'] % 100),
    'seats_total' => (string) $editing['seats_total'],
]);
$input = static fn (string $name, string $label, array $attributes = []): string => field($name, $label, $values[$name] ?? '', $errors, $attributes);

page_header('Flights admin');
require dirname(__DIR__, 2) . '/templates/admin-nav.php';
?>
<section>
    <h1><?= $editing === null ? 'Add a flight' : 'Edit flight ' . e($editing['id']) ?></h1>
    <form method="post" class="panel grid-form">
        <?= csrf_field() ?>
        <?= $input('origin', 'Departure city') ?>
        <?= $input('destination', 'Arrival city') ?>
        <?= $input('departs_at', 'Departure', ['type' => 'datetime-local']) ?>
        <?= $input('arrives_at', 'Arrival (Morocco time)', ['type' => 'datetime-local']) ?>
        <?= $input('price', 'Price in MAD', ['inputmode' => 'decimal']) ?>
        <?= $input('seats_total', 'Seats', ['type' => 'number', 'min' => 1, 'max' => 900]) ?>
        <div class="actions">
            <button class="button"><?= $editing === null ? 'Add flight' : 'Save changes' ?></button>
            <?php if ($editing !== null): ?><a class="button outline" href="<?= e(url('admin/flights.php')) ?>">Stop editing</a><?php endif ?>
        </div>
    </form>
    <h2>All flights</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Flight</th><th>Departure</th><th>Arrival</th><th class="number">Price</th><th class="number">Booked</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($flights->all() as $flight): ?>
            <tr>
                <td><?= e($flight['origin']) ?> to <?= e($flight['destination']) ?></td>
                <td><?= e(when($flight['departs_at'], 'j M Y, H:i')) ?></td>
                <td><?= e(when($flight['arrives_at'], 'j M Y, H:i')) ?></td>
                <td class="number"><?= e(money($flight['price_cents'])) ?></td>
                <td class="number"><?= e($flight['seats_booked']) ?> / <?= e($flight['seats_total']) ?></td>
                <td class="actions">
                    <a href="<?= e(url("admin/flights.php?edit={$flight['id']}")) ?>">Edit</a>
                    <form method="post" action="<?= e(url('admin/flights.php')) ?>" data-confirm="Delete this flight?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($flight['id']) ?>"><button class="link">Delete</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
<?php page_footer();
