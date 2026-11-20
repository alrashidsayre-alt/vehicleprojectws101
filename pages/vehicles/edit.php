<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$vehicleId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$vehicleId) {
    redirect('index.php?status=notfound');
}

try {
    $select = $pdo->prepare('SELECT * FROM vehicles WHERE vehicle_id = :id');
    $select->execute(['id' => $vehicleId]);
    $vehicle = $select->fetch();
} catch (PDOException $exception) {
    write_log('Load vehicle failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}

if (!$vehicle) {
    redirect('index.php?status=notfound');
}

$errors = [];
$old = [
    'plate_number'    => $vehicle['plate_number'],
    'owner_name'      => $vehicle['owner_name'],
    'make'            => $vehicle['make'],
    'model'           => $vehicle['model'],
    'year'            => (string) $vehicle['year'],
    'current_mileage' => (string) $vehicle['current_mileage'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = validate_vehicle($old);
    $newImage = null;

    if (empty($errors)) {
        $upload = upload_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], '../../uploads');

        if ($upload['error'] !== null) {
            $errors['image'] = $upload['error'];
        } else {
            $newImage = $upload['path'];
        }
    }

    if (empty($errors)) {
        try {
            $update = $pdo->prepare(
                'UPDATE vehicles
                 SET plate_number = :plate_number, owner_name = :owner_name, make = :make,
                     model = :model, year = :year, current_mileage = :current_mileage,
                     image_path = :image_path
                 WHERE vehicle_id = :id'
            );
            $update->execute([
                'plate_number'    => $old['plate_number'],
                'owner_name'      => $old['owner_name'],
                'make'            => $old['make'],
                'model'           => $old['model'],
                'year'            => $old['year'],
                'current_mileage' => $old['current_mileage'],
                'image_path'      => $newImage ?? $vehicle['image_path'],
                'id'              => $vehicleId,
            ]);

            if ($newImage !== null && $vehicle['image_path']) {
                @unlink('../../uploads/' . $vehicle['image_path']);
            }

            write_activity_log('Vehicle updated: ' . $old['plate_number']);
            redirect('index.php?status=updated');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['plate_number'] = 'This plate number is already registered.';
            } else {
                write_log('Update vehicle failed: ' . $exception->getMessage());
                $errors['general'] = 'Something went wrong. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Vehicle</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <h1>Edit Vehicle</h1>

    <?php if (isset($errors['general'])): ?>
        <p class="error"><?= e($errors['general']) ?></p>
    <?php endif; ?>

    <form method="post" action="edit.php?id=<?= (int) $vehicleId ?>" enctype="multipart/form-data">
        <label>Plate Number</label>
        <input type="text" name="plate_number" value="<?= e($old['plate_number']) ?>">
        <span class="error"><?= e($errors['plate_number'] ?? '') ?></span>

        <label>Owner Name</label>
        <input type="text" name="owner_name" value="<?= e($old['owner_name']) ?>">
        <span class="error"><?= e($errors['owner_name'] ?? '') ?></span>

        <label>Make</label>
        <input type="text" name="make" value="<?= e($old['make']) ?>">

        <label>Model</label>
        <input type="text" name="model" value="<?= e($old['model']) ?>">

        <label>Year</label>
        <input type="text" name="year" value="<?= e($old['year']) ?>">
        <span class="error"><?= e($errors['year'] ?? '') ?></span>

        <label>Current Mileage</label>
        <input type="text" name="current_mileage" value="<?= e($old['current_mileage']) ?>">
        <span class="error"><?= e($errors['current_mileage'] ?? '') ?></span>

        <label>Replace Image (optional, JPG or PNG, max 2MB)</label>
        <input type="file" name="image">
        <span class="error"><?= e($errors['image'] ?? '') ?></span>

        <button type="submit">Update Vehicle</button>
        <a href="index.php">Cancel</a>
    </form>
</body>
</html>