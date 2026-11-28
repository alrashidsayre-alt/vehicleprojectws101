<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$recordId = filter_input(INPUT_POST, 'record_id', FILTER_VALIDATE_INT);

if (!$recordId) {
    redirect('index.php?status=notfound');
}

try {
    $delete = $pdo->prepare('DELETE FROM service_records WHERE record_id = :id');
    $delete->execute(['id' => $recordId]);

    if ($delete->rowCount() === 0) {
        redirect('index.php?status=notfound');
    }

    write_activity_log('Service record deleted: ID ' . $recordId);
    redirect('index.php?status=deleted');
} catch (PDOException $exception) {
    write_log('Delete service record failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}