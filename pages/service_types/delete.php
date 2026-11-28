<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$typeId = filter_input(INPUT_POST, 'service_type_id', FILTER_VALIDATE_INT);

if (!$typeId) {
    redirect('index.php?status=notfound');
}

try {
    $delete = $pdo->prepare('DELETE FROM service_types WHERE service_type_id = :id');
    $delete->execute(['id' => $typeId]);

    if ($delete->rowCount() === 0) {
        redirect('index.php?status=notfound');
    }

    write_activity_log('Service type deleted: ID ' . $typeId);
    redirect('index.php?status=deleted');
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        redirect('index.php?status=inuse');
    }

    write_log('Delete service type failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}