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
$pendingRequests = $isClient ? 0 : count_pending_requests($pdo);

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
        'SELECT v.plate_number, v.owner_name, t.type_name, r.next_due_date,
                DATEDIFF(r.next_due_date, CURDATE()) AS days_left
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
    $errorMessage = 'We could not load the dashboard numbers. Your data is safe.';
}

$firstName = explode(' ', trim(current_user_name()))[0];

$pageTitle = 'Dashboard';
$basePath = '../';
require $basePath . 'includes/header.php';
?>
<?php if ($status === 'forbidden'): ?>
    <div class="error-box">You do not have permission to open that page.</div>
<?php endif; ?>

<section class="hero">
    <div>
        <h1>Welcome back, <?= e($firstName) ?></h1>
        <p>Here is what is happening at Musang Car Repair Shop today.</p>
    </div>
    <div class="hero-actions">
        <?php if ($isClient): ?>
            <a class="btn btn-gold" href="my_vehicles.php"><?= icon('car') ?> My Vehicles</a>
            <a class="btn btn-outline" href="requests/create.php"><?= icon('inbox') ?> Request a Vehicle</a>
        <?php else: ?>
            <a class="btn btn-gold" href="vehicles/create.php"><?= icon('plus') ?> Add Vehicle</a>
            <a class="btn btn-outline" href="services/create.php"><?= icon('wrench') ?> Log Service</a>
            <?php if ($pendingRequests > 0): ?>
                <a class="btn btn-outline" href="requests/index.php"><?= icon('inbox') ?> Review Requests (<?= $pendingRequests ?>)</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php if ($errorMessage !== ''): ?>
    <?= error_notice($errorMessage) ?>
<?php endif; ?>

<?php if ($isClient && $totalVehicles === 0): ?>
    <div class="success">Your account is ready. Send a vehicle request, or ask the shop to link your vehicle.</div>
<?php endif; ?>

<div class="stats">
    <div class="stat-box">
        <div class="stat-icon"><?= icon('car', 26) ?></div>
        <div><span class="stat-number"><?= $totalVehicles ?></span> <?= $isClient ? 'My Vehicles' : 'Vehicles' ?></div>
    </div>
    <div class="stat-box">
        <div class="stat-icon"><?= icon('wrench', 26) ?></div>
        <div><span class="stat-number"><?= $totalRecords ?></span> Service Records</div>
    </div>
    <div class="stat-box">
        <div class="stat-icon"><?= icon('calendar', 26) ?></div>
        <div><span class="stat-number"><?= count($dueSoon) ?></span> Due in 30 Days</div>
    </div>
</div>

<h2>Coming Up</h2>

<?php if (empty($dueSoon)): ?>
    <?= empty_state('calendar', 'Nothing due soon', 'No services are due in the next 30 days.') ?>
<?php else: ?>
    <table>
        <tr>
            <th>Vehicle</th>
            <th>Owner</th>
            <th>Service</th>
            <th>Due Date</th>
            <th>When</th>
        </tr>
        <?php foreach ($dueSoon as $item): ?>
            <tr>
                <td><strong><?= e($item['plate_number']) ?></strong></td>
                <td><?= e($item['owner_name']) ?></td>
                <td><?= e($item['type_name']) ?></td>
                <td><?= e($item['next_due_date']) ?></td>
                <td><?= due_chip((int) $item['days_left']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>