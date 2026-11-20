<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$errors = [];
$old = [
    'plate_number'    => '',
    'owner_name'      => '',
    'make'            => '',
    'model'           => '',
    'year'            => '',
    'current_mileage' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = validate_vehicle($old);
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
                'INSERT INTO vehicles (plate_number, owner_name, make, model, year, current_mileage, image_path, created_by)
                 VALUES (:plate_number, :owner_name, :make, :model, :year, :current_mileage, :image_path, :created_by)'
            );
            $insert->execute([
                'plate_number'    => $old['plate_number'],
                'owner_name'      => $old['owner_name'],
                'make'            => $old['make'],
                'model'           => $old['model'],
                'year'            => $old['year'],
                'current_mileage' => $old['current_mileage'],
                'image_path'      => $imageName,
                'created_by'      => 1,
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Vehicle</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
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

        <label>Vehicle Image (JPG or PNG, max 2MB)</label>
        <input type="file" name="image">
        <span class="error"><?= e($errors['image'] ?? '') ?></span>

        <button type="submit">Save Vehicle</button>
        <a href="index.php">Cancel</a>
    </form>
</body>
</html>