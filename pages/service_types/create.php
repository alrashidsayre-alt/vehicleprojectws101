<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

$errors = [];
$old = [
    'type_name'       => '',
    'description'     => '',
    'interval_months' => '6',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = validate_service_type($old);

    if (empty($errors)) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO service_types (type_name, description, interval_months)
                 VALUES (:type_name, :description, :interval_months)'
            );
            $insert->execute([
                'type_name'       => $old['type_name'],
                'description'     => $old['description'] !== '' ? $old['description'] : null,
                'interval_months' => $old['interval_months'],
            ]);

            write_activity_log('Service type created: ' . $old['type_name']);
            redirect('index.php?status=created');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['type_name'] = 'This service type already exists.';
            } else {
                write_log('Create service type failed: ' . $exception->getMessage());
                $errors['general'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$formAction = 'create.php';
$buttonLabel = 'Save Service Type';
$pageTitle = 'Add Service Type';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Add Service Type</h1>
<?php require $basePath . 'includes/service_type_form.php'; ?>
<?php require $basePath . 'includes/footer.php'; ?>