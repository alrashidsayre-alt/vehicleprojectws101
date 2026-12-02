<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_login();
require_staff();

$keyword = clean_input($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';
$vehicles = [];
$errorMessage = '';

try {
    $statement = $pdo->prepare(
        'SELECT v.vehicle_id, v.plate_number, v.owner_name, v.make, v.model, v.year,
                v.current_mileage, v.image_path, u.full_name AS created_by_name
         FROM vehicles v
         JOIN users u ON v.created_by = u.user_id
         WHERE v.plate_number LIKE :plate
            OR v.owner_name LIKE :owner
            OR v.make LIKE :make
            OR v.model LIKE :model
         ORDER BY v.vehicle_id DESC'
    );
    $like = '%' . $keyword . '%';
    $statement->execute([
        'plate' => $like,
        'owner' => $like,
        'make'  => $like,
        'model' => $like,
    ]);
    $vehicles = $statement->fetchAll();
} catch (PDOException $exception) {
    write_log('List vehicles failed: ' . $exception->getMessage());
    $errorMessage = 'We could not load the vehicles. Your data is safe.';
}

$messages = [
    'created'  => ['success', 'Vehicle added successfully.', 'Log a service for it', BASE_URL . 'pages/services/create.php'],
    'updated'  => ['success', 'Vehicle updated successfully.'],
    'deleted'  => ['success', 'Vehicle deleted successfully.'],
    'notfound' => ['error', 'That vehicle could not be found. It may have been deleted.'],
    'error'    => ['error', 'Something went wrong. Please try again.'],
];

$pageTitle = 'Vehicles';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<div class="page-head">
    <h1>Vehicles</h1>
    <a class="btn btn-gold" href="create.php"><?= icon('plus') ?> Add Vehicle</a>
</div>

<?php if (isset($messages[$status])): ?>
    <div class="<?= e($messages[$status][0]) ?>">
        <?= e($messages[$status][1]) ?>
        <?php if (isset($messages[$status][2])): ?>
            <a class="next-step" href="<?= e($messages[$status][3]) ?>"><?= e($messages[$status][2]) ?> &rarr;</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form method="get" action="index.php">
    <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="Search plate, owner, make, model">
    <button type="submit"><?= icon('search') ?> Search</button>
</form>

<?php if ($errorMessage !== ''): ?>
    <?= error_notice($errorMessage) ?>
<?php elseif (empty($vehicles) && $keyword !== ''): ?>
    <?= empty_state('search', 'No results for "' . $keyword . '"', 'Check the spelling, or try a plate number, owner name, make, or model.', 'index.php', 'Clear search', 'search') ?>
<?php elseif (empty($vehicles)): ?>
    <?= empty_state('car', 'No vehicles yet', 'Add your first vehicle to start tracking its service history.', 'create.php', 'Add your first vehicle') ?>
<?php else: ?>
    <table>
        <tr>
            <th>Vehicle</th>
            <th>Owner</th>
            <th>Year</th>
            <th>Mileage</th>
            <th>Added By</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($vehicles as $vehicle): ?>
            <tr>
                <td>
                    <div class="cell-vehicle">
                        <?php if ($vehicle['image_path']): ?>
                            <button type="button" class="thumb-button" data-lightbox
                                    data-full="<?= e(BASE_URL . 'uploads/' . $vehicle['image_path']) ?>"
                                    data-caption="<?= e($vehicle['plate_number'] . ' - ' . $vehicle['make'] . ' ' . $vehicle['model'] . ' (' . $vehicle['year'] . ')') ?>"
                                    title="View photo">
                                <img class="thumb" src="<?= e(BASE_URL . 'uploads/' . $vehicle['image_path']) ?>" alt="Photo of <?= e($vehicle['plate_number']) ?>">
                            </button>
                        <?php else: ?>
                            <span class="thumb thumb-empty"><?= icon('car', 22) ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($vehicle['plate_number']) ?></strong>
                            <small><?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></small>
                        </div>
                    </div>
                </td>
                <td><?= e($vehicle['owner_name']) ?></td>
                <td><?= e((string) $vehicle['year']) ?></td>
                <td><?= number_format($vehicle['current_mileage']) ?> km</td>
                <td><?= e($vehicle['created_by_name']) ?></td>
                <td>
                    <div class="actions">
                        <a class="btn-icon" href="edit.php?id=<?= (int) $vehicle['vehicle_id'] ?>" title="Edit">
                            <?= icon('edit') ?>
                        </a>
                        <?php if (current_user_role() === 'admin'): ?>
                            <form method="post" action="delete.php" class="inline-form"
                                  onsubmit="return confirm('Delete this vehicle and all of its service records?');">
                                <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['vehicle_id'] ?>">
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