<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

$status = $_GET['status'] ?? '';
$types = [];
$errorMessage = '';

try {
    $types = $pdo->query(
        'SELECT t.service_type_id, t.type_name, t.description, t.interval_months,
                COUNT(r.record_id) AS times_used
         FROM service_types t
         LEFT JOIN service_records r ON t.service_type_id = r.service_type_id
         GROUP BY t.service_type_id
         ORDER BY t.type_name'
    )->fetchAll();
} catch (PDOException $exception) {
    write_log('List service types failed: ' . $exception->getMessage());
    $errorMessage = 'We could not load the service types. Your data is safe.';
}

$messages = [
    'created'  => ['success', 'Service type added successfully.', 'Log a service record', BASE_URL . 'pages/services/create.php'],
    'updated'  => ['success', 'Service type updated successfully.'],
    'deleted'  => ['success', 'Service type deleted successfully.'],
    'notfound' => ['error', 'That service type could not be found. It may have been deleted.'],
    'inuse'    => ['error', 'This service type is used by existing service records, so it cannot be deleted. Edit it instead, or remove those records first.'],
    'error'    => ['error', 'Something went wrong. Please try again.'],
];

$pageTitle = 'Service Types';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<div class="page-head">
    <h1>Service Types</h1>
    <a class="btn btn-gold" href="create.php"><?= icon('plus') ?> Add Service Type</a>
</div>

<?php if (isset($messages[$status])): ?>
    <div class="<?= e($messages[$status][0]) ?>">
        <?= e($messages[$status][1]) ?>
        <?php if (isset($messages[$status][2])): ?>
            <a class="next-step" href="<?= e($messages[$status][3]) ?>"><?= e($messages[$status][2]) ?> &rarr;</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <?= error_notice($errorMessage) ?>
<?php elseif (empty($types)): ?>
    <?= empty_state('tag', 'No service types yet', 'Add the services your shop offers, such as Oil Change or Brake Service.', 'create.php', 'Add a service type') ?>
<?php else: ?>
    <table>
        <tr>
            <th>Service</th>
            <th>Description</th>
            <th>Interval</th>
            <th>Times Used</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($types as $type): ?>
            <tr>
                <td><?= e($type['type_name']) ?></td>
                <td><?= e($type['description'] ?? '-') ?></td>
                <td><?= (int) $type['interval_months'] ?> months</td>
                <td><?= (int) $type['times_used'] ?></td>
                <td>
                    <div class="actions">
                        <a class="btn-icon" href="edit.php?id=<?= (int) $type['service_type_id'] ?>" title="Edit">
                            <?= icon('edit') ?>
                        </a>
                        <form method="post" action="delete.php" class="inline-form"
                              onsubmit="return confirm('Delete this service type?');">
                            <input type="hidden" name="service_type_id" value="<?= (int) $type['service_type_id'] ?>">
                            <button type="submit" class="btn-icon btn-icon-danger" title="Delete">
                                <?= icon('trash') ?>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>