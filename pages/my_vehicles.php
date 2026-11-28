<?php
require_once '../includes/auth.php';
require_role('client');

$vehicles = [];
$history = [];
$errorMessage = '';

try {
    $vehicleStatement = $pdo->prepare(
        'SELECT vehicle_id, plate_number, make, model, year, current_mileage
         FROM vehicles
         WHERE owner_user_id = :uid
         ORDER BY plate_number'
    );
    $vehicleStatement->execute(['uid' => current_user_id()]);
    $vehicles = $vehicleStatement->fetchAll();

    $historyStatement = $pdo->prepare(
        'SELECT r.vehicle_id, r.service_date, t.type_name, r.mileage, r.cost, r.next_due_date, r.notes
         FROM service_records r
         JOIN service_types t ON r.service_type_id = t.service_type_id
         JOIN vehicles v ON r.vehicle_id = v.vehicle_id
         WHERE v.owner_user_id = :uid
         ORDER BY r.service_date DESC'
    );
    $historyStatement->execute(['uid' => current_user_id()]);

    foreach ($historyStatement->fetchAll() as $row) {
        $history[$row['vehicle_id']][] = $row;
    }
} catch (PDOException $exception) {
    write_log('My vehicles failed: ' . $exception->getMessage());
    $errorMessage = 'Unable to load your vehicles right now.';
}

$pageTitle = 'My Vehicles';
$basePath = '../';
require $basePath . 'includes/header.php';
?>
<h1>My Vehicles</h1>

<?php if ($errorMessage !== ''): ?>
    <p class="error"><?= e($errorMessage) ?></p>
<?php endif; ?>

<?php if (empty($vehicles)): ?>
    <p>No vehicles are linked to your account yet. Please ask the shop to link your vehicle.</p>
<?php else: ?>
    <?php foreach ($vehicles as $vehicle): ?>
        <section class="vehicle-card">
            <h2><?= e($vehicle['plate_number']) ?></h2>
            <p class="vehicle-meta">
                <?= e($vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') ?>
                &middot; <?= number_format($vehicle['current_mileage']) ?> km
            </p>

            <?php if (empty($history[$vehicle['vehicle_id']])): ?>
                <p>No service history yet.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Date</th>
                        <th>Service</th>
                        <th>Mileage</th>
                        <th>Cost</th>
                        <th>Next Due</th>
                        <th>Notes</th>
                    </tr>
                    <?php foreach ($history[$vehicle['vehicle_id']] as $service): ?>
                        <tr>
                            <td><?= e($service['service_date']) ?></td>
                            <td><?= e($service['type_name']) ?></td>
                            <td><?= number_format($service['mileage']) ?> km</td>
                            <td><?= e(format_peso((float) $service['cost'])) ?></td>
                            <td><?= e($service['next_due_date'] ?? '-') ?></td>
                            <td><?= e($service['notes'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>