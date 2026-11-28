<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_login();

$keyword = clean_input($_GET['keyword'] ?? '');
$typeFilter = clean_input($_GET['service_type_id'] ?? '');
$status = $_GET['status'] ?? '';
$records = [];
$serviceTypes = [];
$errorMessage = '';

try {
    $serviceTypes = get_service_type_options($pdo);
    $records = get_service_records($pdo, $keyword, $typeFilter);
} catch (PDOException $exception) {
    write_log('List service records failed: ' . $exception->getMessage());
    $errorMessage = 'Unable to load service records right now.';
}

$messages = [
    'created'  => ['success', 'Service record added successfully.'],
    'updated'  => ['success', 'Service record updated successfully.'],
    'deleted'  => ['success', 'Service record deleted successfully.'],
    'notfound' => ['error', 'Service record not found.'],
    'error'    => ['error', 'Something went wrong. Please try again.'],
];

$exportQuery = http_build_query(['keyword' => $keyword, 'service_type_id' => $typeFilter]);

$pageTitle = 'Service Records';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<div class="page-head">
    <h1>Service Records</h1>
    <div class="page-head-actions">
        <a class="btn btn-outline" href="export.php?<?= e($exportQuery) ?>"><?= icon('download') ?> Export CSV</a>
        <a class="btn btn-gold" href="create.php"><?= icon('plus') ?> Add Record</a>
    </div>
</div>

<?php if (isset($messages[$status])): ?>
    <div class="<?= e($messages[$status][0]) ?>"><?= e($messages[$status][1]) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <p class="error"><?= e($errorMessage) ?></p>
<?php endif; ?>

<form method="get" action="index.php">
    <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="Search plate or owner">
    <select name="service_type_id">
        <option value="">All service types</option>
        <?php foreach ($serviceTypes as $type): ?>
            <option value="<?= (int) $type['service_type_id'] ?>"
                <?= $typeFilter === (string) $type['service_type_id'] ? 'selected' : '' ?>>
                <?= e($type['type_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit"><?= icon('search') ?> Filter</button>
</form>

<?php if (empty($records)): ?>
    <p>No service records found.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Date</th>
            <th>Vehicle</th>
            <th>Service</th>
            <th>Mechanic</th>
            <th>Mileage</th>
            <th>Cost</th>
            <th>Next Due</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($records as $record): ?>
            <tr>
                <td><?= e($record['service_date']) ?></td>
                <td><?= e($record['plate_number'] . ' (' . $record['make'] . ' ' . $record['model'] . ')') ?></td>
                <td><?= e($record['type_name']) ?></td>
                <td><?= e($record['mechanic']) ?></td>
                <td><?= number_format($record['mileage']) ?> km</td>
                <td><?= e(format_peso((float) $record['cost'])) ?></td>
                <td><?= e($record['next_due_date'] ?? '-') ?></td>
                <td>
                    <div class="actions">
                        <a class="btn-icon" href="edit.php?id=<?= (int) $record['record_id'] ?>" title="Edit">
                            <?= icon('edit') ?>
                        </a>
                        <?php if (current_user_role() === 'admin'): ?>
                            <form method="post" action="delete.php" class="inline-form"
                                  onsubmit="return confirm('Delete this service record?');">
                                <input type="hidden" name="record_id" value="<?= (int) $record['record_id'] ?>">
                                <button type="submit" class="btn-icon btn-icon-danger" title="Delete">
                                    <?= icon('trash') ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>