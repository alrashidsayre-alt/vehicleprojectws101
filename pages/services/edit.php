<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_login();

$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$recordId) {
    redirect('index.php?status=notfound');
}

$errors = [];
$vehicles = [];
$serviceTypes = [];

try {
    $select = $pdo->prepare('SELECT * FROM service_records WHERE record_id = :id');
    $select->execute(['id' => $recordId]);
    $record = $select->fetch();

    $vehicles = get_vehicle_options($pdo);
    $serviceTypes = get_service_type_options($pdo);
} catch (PDOException $exception) {
    write_log('Load service record failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}

if (!$record) {
    redirect('index.php?status=notfound');
}

$old = [
    'vehicle_id'      => (string) $record['vehicle_id'],
    'service_type_id' => (string) $record['service_type_id'],
    'service_date'    => $record['service_date'],
    'mileage'         => (string) $record['mileage'],
    'cost'            => (string) $record['cost'],
    'next_due_date'   => $record['next_due_date'] ?? '',
    'notes'           => $record['notes'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = validate_service_record($old);

    if (empty($errors)) {
        try {
            $update = $pdo->prepare(
                'UPDATE service_records
                 SET vehicle_id = :vehicle_id, service_type_id = :service_type_id,
                     service_date = :service_date, mileage = :mileage, cost = :cost,
                     notes = :notes, next_due_date = :next_due_date
                 WHERE record_id = :id'
            );
            $update->execute([
                'vehicle_id'      => $old['vehicle_id'],
                'service_type_id' => $old['service_type_id'],
                'service_date'    => $old['service_date'],
                'mileage'         => $old['mileage'],
                'cost'            => $old['cost'],
                'notes'           => $old['notes'] !== '' ? $old['notes'] : null,
                'next_due_date'   => $old['next_due_date'] !== '' ? $old['next_due_date'] : null,
                'id'              => $recordId,
            ]);

            write_activity_log('Service record updated: ID ' . $recordId);
            redirect('index.php?status=updated');
        } catch (PDOException $exception) {
            write_log('Update service record failed: ' . $exception->getMessage());
            $errors['general'] = 'Could not update the record. Please try again.';
        }
    }
}

$formAction = 'edit.php?id=' . (int) $recordId;
$buttonLabel = 'Update Record';
$pageTitle = 'Edit Service Record';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Edit Service Record</h1>
<?php require $basePath . 'includes/service_form.php'; ?>
<?php require $basePath . 'includes/footer.php'; ?>