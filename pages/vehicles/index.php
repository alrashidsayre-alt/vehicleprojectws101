<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';

$keyword = clean_input($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';
$vehicles = [];
$errorMessage = '';

try {
    $statement = $pdo->prepare(
        'SELECT v.vehicle_id, v.plate_number, v.owner_name, v.make, v.model, v.year,
                v.current_mileage, u.full_name AS created_by_name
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
    $errorMessage = 'Unable to load vehicles right now.';
}

$messages = [
    'created'  => ['success', 'Vehicle added successfully.'],
    'updated'  => ['success', 'Vehicle updated successfully.'],
    'deleted'  => ['success', 'Vehicle deleted successfully.'],
    'notfound' => ['error', 'Vehicle not found.'],
    'error'    => ['error', 'Something went wrong. Please try again.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vehicles</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <h1>Vehicles</h1>

    <?php if (isset($messages[$status])): ?>
        <div class="<?= e($messages[$status][0]) ?>"><?= e($messages[$status][1]) ?></div>
    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>
        <p class="error"><?= e($errorMessage) ?></p>
    <?php endif; ?>

    <form method="get" action="index.php">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="Plate, owner, make, model">
        <button type="submit">Search</button>
    </form>

    <p><a href="create.php">+ Add Vehicle</a></p>

    <?php if (empty($vehicles)): ?>
        <p>No vehicles found.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Plate</th>
                <th>Owner</th>
                <th>Vehicle</th>
                <th>Year</th>
                <th>Mileage</th>
                <th>Added By</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($vehicles as $vehicle): ?>
                <tr>
                    <td><?= e($vehicle['plate_number']) ?></td>
                    <td><?= e($vehicle['owner_name']) ?></td>
                    <td><?= e($vehicle['make'] . ' ' . $vehicle['model']) ?></td>
                    <td><?= e((string) $vehicle['year']) ?></td>
                    <td><?= number_format($vehicle['current_mileage']) ?> km</td>
                    <td><?= e($vehicle['created_by_name']) ?></td>
                    <td>
                        <a href="edit.php?id=<?= (int) $vehicle['vehicle_id'] ?>">Edit</a>
                        <form method="post" action="delete.php" class="inline-form"
                              onsubmit="return confirm('Delete this vehicle and all of its service records?');">
                            <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['vehicle_id'] ?>">
                            <button type="submit" class="link-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>