<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('client');

const MAX_PENDING_REQUESTS = 5;

$errors = [];
$old = [
    'plate_number'    => '',
    'make'            => '',
    'model'           => '',
    'year'            => '',
    'current_mileage' => '',
    'notes'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $errors = validate_vehicle_request($old + ['owner_name' => current_user_name()]);
    $imageName = null;

    if (empty($errors)) {
        try {
            $pendingStatement = $pdo->prepare("SELECT COUNT(*) FROM vehicle_requests WHERE client_id = :client_id AND status = 'pending'");
            $pendingStatement->execute(['client_id' => current_user_id()]);

            if ((int) $pendingStatement->fetchColumn() >= MAX_PENDING_REQUESTS) {
                $errors['general'] = 'You already have ' . MAX_PENDING_REQUESTS . ' pending requests. Please wait for the shop to review them.';
            } elseif (plate_is_taken($pdo, $old['plate_number'])) {
                $errors['plate_number'] = 'This plate number is already registered or has a pending request. If it is your vehicle, ask the shop to link it to your account.';
            }
        } catch (PDOException $exception) {
            write_log('Check vehicle request failed: ' . $exception->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }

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
                'INSERT INTO vehicle_requests (client_id, plate_number, make, model, year, current_mileage, notes, image_path)
                 VALUES (:client_id, :plate_number, :make, :model, :year, :current_mileage, :notes, :image_path)'
            );
            $insert->execute([
                'client_id'       => current_user_id(),
                'plate_number'    => $old['plate_number'],
                'make'            => $old['make'],
                'model'           => $old['model'],
                'year'            => $old['year'],
                'current_mileage' => $old['current_mileage'],
                'notes'           => $old['notes'] !== '' ? $old['notes'] : null,
                'image_path'      => $imageName,
            ]);

            write_activity_log('Vehicle request submitted: ' . $old['plate_number'] . ' by ' . current_user_name());
            redirect('index.php?status=submitted');
        } catch (PDOException $exception) {
            if ($imageName !== null) {
                @unlink('../../uploads/' . $imageName);
            }

            write_log('Create vehicle request failed: ' . $exception->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Request a Vehicle';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Request a Vehicle</h1>

<p>Send your vehicle details to the shop. When you bring it in, staff will check the details and approve it, and it will appear in My Vehicles.</p>

<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<form method="post" action="create.php" enctype="multipart/form-data">
    <label>Plate Number</label>
    <input type="text" name="plate_number" value="<?= e($old['plate_number']) ?>">
    <span class="error"><?= e($errors['plate_number'] ?? '') ?></span>

    <label>Make</label>
    <input type="text" name="make" value="<?= e($old['make']) ?>">
    <span class="error"><?= e($errors['make'] ?? '') ?></span>

    <label>Model</label>
    <input type="text" name="model" value="<?= e($old['model']) ?>">
    <span class="error"><?= e($errors['model'] ?? '') ?></span>

    <label>Year</label>
    <input type="text" name="year" value="<?= e($old['year']) ?>">
    <span class="error"><?= e($errors['year'] ?? '') ?></span>

    <label>Current Mileage (km)</label>
    <input type="text" name="current_mileage" value="<?= e($old['current_mileage']) ?>">
    <span class="error"><?= e($errors['current_mileage'] ?? '') ?></span>

    <label>Notes for the shop (optional)</label>
    <textarea name="notes" rows="3"><?= e($old['notes']) ?></textarea>
    <span class="error"><?= e($errors['notes'] ?? '') ?></span>

    <label>Vehicle Photo (optional, JPG or PNG, max 2MB)</label>
    <input type="file" name="image">
    <span class="error"><?= e($errors['image'] ?? '') ?></span>

    <button type="submit"><?= icon('inbox') ?> Send Request</button>
    <a href="index.php">Cancel</a>
</form>

<?php require $basePath . 'includes/footer.php'; ?>