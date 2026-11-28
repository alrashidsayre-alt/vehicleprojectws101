<?php
require_once '../includes/auth.php';
require_login();

$status = $_GET['status'] ?? '';
$isClient = current_user_role() === 'client';
$ownerFilter = $isClient ? ' AND v.owner_user_id = :uid' : '';
$params = $isClient ? ['uid' => current_user_id()] : [];

$totalVehicles = 0;
$totalRecords = 0;
$dueSoon = [];
$errorMessage = '';

try {
    $vehicleStatement = $pdo->prepare('SELECT COUNT(*) FROM vehicles v WHERE 1 = 1' . $ownerFilter);
    $vehicleStatement->execute($params);
    $totalVehicles = (int) $vehicleStatement->fetchColumn();

    $recordStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM service_records r
         JOIN vehicles v ON r.vehicle_id = v.vehicle_id
         WHERE 1 = 1' . $ownerFilter
    );
    $recordStatement->execute($params);
    $totalRecords = (int) $recordStatement->fetchColumn();

    $dueStatement = $pdo->prepare(
        'SELECT v.plate_number, v.owner_name, t.type_name, r.next_due_date
         FROM service_records r
         JOIN vehicles v ON r.vehicle_id = v.vehicle_id
         JOIN service_types t ON r.service_type_id = t.service_type_id
         WHERE r.next_due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)' . $ownerFilter . '
         ORDER BY r.next_due_date ASC'
    );
    $dueStatement->execute($params);
    $dueSoon = $dueStatement->fetchAll();
} catch (PDOException $exception) {
    write_log('Dashboard failed: ' . $exception->getMessage());
    $errorMessage = 'Unable to load dashboard data right now.';
}

$pageTitle = 'Dashboard';
$basePath = '../';
require $basePath . 'includes/header.php';
?>
<h1>Dashboard</h1>

<?php if ($status === 'forbidden'): ?>
    <div class="error-box">You do not have permission to open that page.</div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <p class="error"><?= e($errorMessage) ?></p>
<?php endif; ?>

<p>Welcome, <strong><?= e(current_user_name()) ?></strong>.</p>

<?php if ($isClient && $totalVehicles === 0): ?>
    <div class="success">Your account is ready. The shop will link your vehicles to it, and they will appear here.</div>
<?php endif; ?>

<div class="stats">
    <div class="stat-box">
        <div class="stat-icon"><?= icon('car', 24) ?></div>
        <div><span class="stat-number"><?= $totalVehicles ?></span> <?= $isClient ? 'My Vehicles' : 'Vehicles' ?></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon"><?= icon('wrench', 24) ?></div>
        <div><span class="stat-number"><?= $totalRecords ?></span> Service Records</div>
    </div>
    <div class="stat-box">
        <div class="stat-icon"><?= icon('calendar', 24) ?></div>
        <div><span class="stat-number"><?= count($dueSoon) ?></span> Due in 30 Days</div>
    </div>
</div>

<h2>Due Within 30 Days</h2>

<?php if (empty($dueSoon)): ?>
    <p>No services are due soon.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Vehicle</th>
            <th>Owner</th>
            <th>Service</th>
            <th>Due Date</th>
        </tr>
        <?php foreach ($dueSoon as $item): ?>
            <tr>
                <td><?= e($item['plate_number']) ?></td>
                <td><?= e($item['owner_name']) ?></td>
                <td><?= e($item['type_name']) ?></td>
                <td><?= e($item['next_due_date']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>