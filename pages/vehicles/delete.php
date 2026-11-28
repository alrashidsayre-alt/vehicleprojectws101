<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$vehicleId = filter_input(INPUT_POST, 'vehicle_id', FILTER_VALIDATE_INT);

if (!$vehicleId) {
    redirect('index.php?status=notfound');
}

try {
    $select = $pdo->prepare('SELECT plate_number, image_path FROM vehicles WHERE vehicle_id = :id');
    $select->execute(['id' => $vehicleId]);
    $vehicle = $select->fetch();

    if (!$vehicle) {
        redirect('index.php?status=notfound');
    }

    $delete = $pdo->prepare('DELETE FROM vehicles WHERE vehicle_id = :id');
    $delete->execute(['id' => $vehicleId]);

    if ($vehicle['image_path']) {
        @unlink('../../uploads/' . $vehicle['image_path']);
    }

    write_activity_log('Vehicle deleted: ' . $vehicle['plate_number']);
    redirect('index.php?status=deleted');
} catch (PDOException $exception) {
    write_log('Delete vehicle failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}