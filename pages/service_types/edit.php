<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

$typeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$typeId) {
    redirect('index.php?status=notfound');
}

try {
    $select = $pdo->prepare('SELECT * FROM service_types WHERE service_type_id = :id');
    $select->execute(['id' => $typeId]);
    $type = $select->fetch();
} catch (PDOException $exception) {
    write_log('Load service type failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}

if (!$type) {
    redirect('index.php?status=notfound');
}

$errors = [];
$old = [
    'type_name'       => $type['type_name'],
    'description'     => $type['description'] ?? '',
    'interval_months' => (string) $type['interval_months'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = validate_service_type($old);

    if (empty($errors)) {
        try {
            $update = $pdo->prepare(
                'UPDATE service_types
                 SET type_name = :type_name, description = :description, interval_months = :interval_months
                 WHERE service_type_id = :id'
            );
            $update->execute([
                'type_name'       => $old['type_name'],
                'description'     => $old['description'] !== '' ? $old['description'] : null,
                'interval_months' => $old['interval_months'],
                'id'              => $typeId,
            ]);

            write_activity_log('Service type updated: ' . $old['type_name']);
            redirect('index.php?status=updated');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['type_name'] = 'This service type already exists.';
            } else {
                write_log('Update service type failed: ' . $exception->getMessage());
                $errors['general'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$formAction = 'edit.php?id=' . (int) $typeId;
$buttonLabel = 'Update Service Type';
$pageTitle = 'Edit Service Type';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Edit Service Type</h1>
<?php require $basePath . 'includes/service_type_form.php'; ?>
<?php require $basePath . 'includes/footer.php'; ?>