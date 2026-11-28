<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_login();

$errors = [];
$vehicles = [];
$serviceTypes = [];
$old = [
    'vehicle_id'      => '',
    'service_type_id' => '',
    'service_date'    => date('Y-m-d'),
    'mileage'         => '',
    'cost'            => '',
    'next_due_date'   => '',
    'notes'           => '',
];

try {
    $vehicles = get_vehicle_options($pdo);
    $serviceTypes = get_service_type_options($pdo);
} catch (PDOException $exception) {
    write_log('Load form options failed: ' . $exception->getMessage());
    $errors['general'] = 'Unable to load the form. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = array_merge($errors, validate_service_record($old));

    if (empty($errors)) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO service_records
                    (vehicle_id, service_type_id, performed_by, service_date, mileage, cost, notes, next_due_date)
                 VALUES
                    (:vehicle_id, :service_type_id, :performed_by, :service_date, :mileage, :cost, :notes, :next_due_date)'
            );
            $insert->execute([
                'vehicle_id'      => $old['vehicle_id'],
                'service_type_id' => $old['service_type_id'],
                'performed_by'    => 2,
                'service_date'    => $old['service_date'],
                'mileage'         => $old['mileage'],
                'cost'            => $old['cost'],
                'notes'           => $old['notes'] !== '' ? $old['notes'] : null,
                'next_due_date'   => $old['next_due_date'] !== '' ? $old['next_due_date'] : null,
            ]);

            write_activity_log('Service record created for vehicle ID ' . $old['vehicle_id']);
            redirect('index.php?status=created');
        } catch (PDOException $exception) {
            write_log('Create service record failed: ' . $exception->getMessage());
            $errors['general'] = 'Could not save the record. Check the selected vehicle and service type.';
        }
    }
}

$formAction = 'create.php';
$buttonLabel = 'Save Record';
$pageTitle = 'Add Service Record';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Add Service Record</h1>
<?php require $basePath . 'includes/service_form.php'; ?>
<?php require $basePath . 'includes/footer.php'; ?>