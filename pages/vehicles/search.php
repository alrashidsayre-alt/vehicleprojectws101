<?php
require_once '../../includes/functions.php';

$vehicles = [
    ['plate_number' => 'ABC 1234', 'owner_name' => 'Juan Dela Cruz', 'make' => 'Toyota', 'model' => 'Vios'],
    ['plate_number' => 'XYZ 5678', 'owner_name' => 'Maria Santos',   'make' => 'Honda',  'model' => 'Civic'],
    ['plate_number' => 'DEF 9012', 'owner_name' => 'Pedro Reyes',    'make' => 'Toyota', 'model' => 'Hilux'],
];

$keyword = clean_input($_GET['keyword'] ?? '');
$results = [];

foreach ($vehicles as $vehicle) {
    if ($keyword === '' || stripos(implode(' ', $vehicle), $keyword) !== false) {
        $results[] = $vehicle;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Vehicles</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <h1>Search Vehicles</h1>

    <form method="get" action="search.php">
        <input type="text" name="keyword" value="<?= e($keyword) ?>" placeholder="Plate, owner, make, model">
        <button type="submit">Search</button>
    </form>

    <?php if (empty($results)): ?>
        <p>No vehicles found.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Plate</th>
                <th>Owner</th>
                <th>Make</th>
                <th>Model</th>
            </tr>
            <?php foreach ($results as $vehicle): ?>
                <tr>
                    <td><?= e($vehicle['plate_number']) ?></td>
                    <td><?= e($vehicle['owner_name']) ?></td>
                    <td><?= e($vehicle['make']) ?></td>
                    <td><?= e($vehicle['model']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>