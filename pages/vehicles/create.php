<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_staff();

$errors = [];
$clients = [];
$old = [
    'plate_number'    => '',
    'owner_name'      => '',
    'owner_user_id'   => '',
    'make'            => '',
    'model'           => '',
    'year'            => '',
    'current_mileage' => '',
];

try {
    $clients = get_client_options($pdo);
} catch (PDOException $exception) {
    write_log('Load clients failed: ' . $exception->getMessage());
    $errors['general'] = 'Unable to load the form. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = array_merge($errors, validate_vehicle($old));
    $validClientIds = array_map('intval', array_column($clients, 'user_id'));

    if ($old['owner_user_id'] !== '' && !in_array((int) $old['owner_user_id'], $validClientIds, true)) {
        $errors['owner_user_id'] = 'Select a valid client account.';
    }

    $imageName = null;

    if (empty($errors)) {
        $upload = upload_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], '../../uploads');

        if ($upload['error'] !== null) {
            $errors['image'] = $upload['error'];
        } else {
            $imageName = $upload['path'];
        }
    }

    if (empty($errors)) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO vehicles (plate_number, owner_name, owner_user_id, make, model, year, current_mileage, image_path, created_by)
                 VALUES (:plate_number, :owner_name, :owner_user_id, :make, :model, :year, :current_mileage, :image_path, :created_by)'
            );
            $insert->execute([
                'plate_number'    => $old['plate_number'],
                'owner_name'      => $old['owner_name'],
                'owner_user_id'   => $old['owner_user_id'] !== '' ? (int) $old['owner_user_id'] : null,
                'make'            => $old['make'],
                'model'           => $old['model'],
                'year'            => $old['year'],
                'current_mileage' => $old['current_mileage'],
                'image_path'      => $imageName,
                'created_by'      => current_user_id(),
            ]);

            write_activity_log('Vehicle created: ' . $old['plate_number']);
            redirect('index.php?status=created');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['plate_number'] = 'This plate number is already registered.';
            } else {
                write_log('Create vehicle failed: ' . $exception->getMessage());
                $errors['general'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add Vehicle';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Add Vehicle</h1>

<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<form method="post" action="create.php" enctype="multipart/form-data">
    <label>Plate Number</label>
    <input type="text" name="plate_number" value="<?= e($old['plate_number']) ?>">
    <span class="error"><?= e($errors['plate_number'] ?? '') ?></span>

    <label>Owner Name</label>
    <input type="text" name="owner_name" value="<?= e($old['owner_name']) ?>">
    <span class="error"><?= e($errors['owner_name'] ?? '') ?></span>

    <label>Client Account (optional)</label>
    <select name="owner_user_id">
        <option value="">-- Not linked --</option>
        <?php foreach ($clients as $client): ?>
            <option value="<?= (int) $client['user_id'] ?>"
                <?= $old['owner_user_id'] === (string) $client['user_id'] ? 'selected' : '' ?>>
                <?= e($client['full_name'] . ' (' . $client['username'] . ')') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span class="error"><?= e($errors['owner_user_id'] ?? '') ?></span>

    <label>Make</label>
    <input type="text" name="make" value="<?= e($old['make']) ?>">
    <span class="error"><?= e($errors['make'] ?? '') ?></span>

    <label>Model</label>
    <input type="text" name="model" value="<?= e($old['model']) ?>">
    <span class="error"><?= e($errors['model'] ?? '') ?></span>

    <label>Year</label>
    <input type="text" name="year" value="<?= e($old['year']) ?>">
    <span class="error"><?= e($errors['year'] ?? '') ?></span>

    <label>Current Mileage</label>
    <input type="text" name="current_mileage" value="<?= e($old['current_mileage']) ?>">
    <span class="error"><?= e($errors['current_mileage'] ?? '') ?></span>

    <label>Vehicle Image (JPG or PNG, max 2MB)</label>
    <input type="file" name="image">
    <span class="error"><?= e($errors['image'] ?? '') ?></span>

    <button type="submit"><?= icon('plus') ?> Save Vehicle</button>
    <a href="index.php">Cancel</a>
</form>

<?php require $basePath . 'includes/footer.php'; ?>