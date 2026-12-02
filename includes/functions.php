<?php

function clean_input(string $value): string
{
    return trim($value);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function is_valid_plate(string $plate): bool
{
    return preg_match('/^[A-Z0-9]{2,4}[- ]?[A-Z0-9]{3,4}$/i', $plate) === 1;
}

function validate_vehicle(array $data): array
{
    $errors = [];

    if ($data['plate_number'] === '' || !is_valid_plate($data['plate_number'])) {
        $errors['plate_number'] = 'Enter a valid plate number.';
    }

    if ($data['owner_name'] === '' || strlen($data['owner_name']) > 100) {
        $errors['owner_name'] = 'Owner name is required (max 100 characters).';
    }

    if ($data['make'] === '' || strlen($data['make']) > 50) {
        $errors['make'] = 'Make is required (max 50 characters).';
    }

    if ($data['model'] === '' || strlen($data['model']) > 50) {
        $errors['model'] = 'Model is required (max 50 characters).';
    }

    if (!ctype_digit($data['year']) || $data['year'] < 1950 || $data['year'] > date('Y') + 1) {
        $errors['year'] = 'Enter a valid year.';
    }

    if (!ctype_digit($data['current_mileage'])) {
        $errors['current_mileage'] = 'Mileage must be a whole number.';
    }

    return $errors;
}

function format_peso(float $amount): string
{
    return '₱' . number_format($amount, 2);
}

function write_log(string $message): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents(__DIR__ . '/../logs/error.log', $line, FILE_APPEND);
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function upload_image(array $file, string $targetDir): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Upload failed. Please try again.'];
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Image must be 2MB or smaller.'];
    }

    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    $mimeType = mime_content_type($file['tmp_name']);

    if (!isset($allowedTypes[$mimeType])) {
        return ['path' => null, 'error' => 'Only JPG and PNG images are allowed.'];
    }

    $fileName = uniqid('vehicle_', true) . '.' . $allowedTypes[$mimeType];
    $destination = rtrim($targetDir, '/') . '/' . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['path' => null, 'error' => 'Could not save the image.'];
    }

    return ['path' => $fileName, 'error' => null];
}

function write_activity_log(string $message): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    file_put_contents(__DIR__ . '/../logs/activity.log', $line, FILE_APPEND);
}

function is_valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);

    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function validate_service_record(array $data): array
{
    $errors = [];

    if (!ctype_digit($data['vehicle_id']) || (int) $data['vehicle_id'] < 1) {
        $errors['vehicle_id'] = 'Select a vehicle.';
    }

    if (!ctype_digit($data['service_type_id']) || (int) $data['service_type_id'] < 1) {
        $errors['service_type_id'] = 'Select a service type.';
    }

    if (!is_valid_date($data['service_date'])) {
        $errors['service_date'] = 'Enter a valid service date.';
    }

    if (!ctype_digit($data['mileage'])) {
        $errors['mileage'] = 'Mileage must be a whole number.';
    }

    if (!is_numeric($data['cost']) || $data['cost'] < 0) {
        $errors['cost'] = 'Cost must be a positive number.';
    }

    if ($data['next_due_date'] !== '') {
        if (!is_valid_date($data['next_due_date'])) {
            $errors['next_due_date'] = 'Enter a valid due date.';
        } elseif (!isset($errors['service_date']) && $data['next_due_date'] < $data['service_date']) {
            $errors['next_due_date'] = 'Due date cannot be before the service date.';
        }
    }

    if (strlen($data['notes']) > 1000) {
        $errors['notes'] = 'Notes must be 1000 characters or less.';
    }

    return $errors;
}

function get_vehicle_options(PDO $pdo): array
{
    return $pdo->query('SELECT vehicle_id, plate_number, make, model FROM vehicles ORDER BY plate_number')->fetchAll();
}

function get_service_type_options(PDO $pdo): array
{
    return $pdo->query('SELECT service_type_id, type_name FROM service_types ORDER BY type_name')->fetchAll();
}

function validate_registration(array $data): array
{
    $errors = [];

    if ($data['full_name'] === '' || strlen($data['full_name']) > 100) {
        $errors['full_name'] = 'Full name is required (max 100 characters).';
    }

    if (preg_match('/^[A-Za-z0-9_]{3,50}$/', $data['username']) !== 1) {
        $errors['username'] = 'Username must be 3 to 50 letters, numbers, or underscores.';
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if (strlen($data['password']) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }

    if ($data['password'] !== $data['confirm_password']) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    return $errors;
}

function validate_service_type(array $data): array
{
    $errors = [];

    if ($data['type_name'] === '' || strlen($data['type_name']) > 80) {
        $errors['type_name'] = 'Service name is required (max 80 characters).';
    }

    if (strlen($data['description']) > 255) {
        $errors['description'] = 'Description must be 255 characters or less.';
    }

    if (!ctype_digit($data['interval_months']) || $data['interval_months'] < 1 || $data['interval_months'] > 120) {
        $errors['interval_months'] = 'Interval must be a whole number from 1 to 120.';
    }

    return $errors;
}

function get_service_records(PDO $pdo, string $keyword, string $typeFilter): array
{
    $sql = 'SELECT r.record_id, v.plate_number, v.make, v.model, t.type_name,
                   u.full_name AS mechanic, r.service_date, r.mileage, r.cost, r.next_due_date
            FROM service_records r
            JOIN vehicles v ON r.vehicle_id = v.vehicle_id
            JOIN service_types t ON r.service_type_id = t.service_type_id
            JOIN users u ON r.performed_by = u.user_id
            WHERE (v.plate_number LIKE :plate OR v.owner_name LIKE :owner)';
    $params = ['plate' => '%' . $keyword . '%', 'owner' => '%' . $keyword . '%'];

    if (ctype_digit($typeFilter)) {
        $sql .= ' AND r.service_type_id = :type_id';
        $params['type_id'] = (int) $typeFilter;
    }

    $sql .= ' ORDER BY r.service_date DESC, r.record_id DESC';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function icon(string $name, int $size = 18): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'car'       => '<path d="M5 17H3v-5l2-5h14l2 5v5h-2"/><circle cx="7.5" cy="17" r="2"/><circle cx="16.5" cy="17" r="2"/><path d="M5 12h14"/>',
        'wrench'    => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"/>',
        'tag'       => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'login'     => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17-5-5 5-5"/><path d="M3 12h12" transform="translate(3 0)"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
        'user'      => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'download'  => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash'     => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'users'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'alert'     => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'close'     => '<path d="M18 6 6 18M6 6l12 12"/>',
        'inbox'     => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.7 4H7.3a2 2 0 0 0-1.8 1.1z"/>',
        'check'     => '<path d="M20 6 9 17l-5-5"/>',
        'eye'       => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'close'     => '<path d="M18 6 6 18M6 6l12 12"/>',
    ];

    $body = $paths[$name] ?? '';

    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $body . '</svg>';
}

function get_client_options(PDO $pdo): array
{
    return $pdo->query("SELECT user_id, full_name, username FROM users WHERE role = 'client' ORDER BY full_name")->fetchAll();
}

function validate_admin_user(array $data): array
{
    $errors = validate_registration($data);

    if (!in_array($data['role'], ['admin', 'staff', 'client'], true)) {
        $errors['role'] = 'Select a valid role.';
    }

    return $errors;
}

function validate_vehicle_request(array $data): array
{
    $errors = validate_vehicle($data);

    if (strlen($data['notes']) > 255) {
        $errors['notes'] = 'Notes must be 255 characters or less.';
    }

    return $errors;
}

function plate_is_taken(PDO $pdo, string $plate): bool
{
    $statement = $pdo->prepare(
        "SELECT (SELECT COUNT(*) FROM vehicles WHERE plate_number = :vehicle_plate)
              + (SELECT COUNT(*) FROM vehicle_requests WHERE plate_number = :request_plate AND status = 'pending')"
    );
    $statement->execute(['vehicle_plate' => $plate, 'request_plate' => $plate]);

    return (int) $statement->fetchColumn() > 0;
}

function count_pending_requests(PDO $pdo): int
{
    try {
        return (int) $pdo->query("SELECT COUNT(*) FROM vehicle_requests WHERE status = 'pending'")->fetchColumn();
    } catch (PDOException $exception) {
        write_log('Count pending requests failed: ' . $exception->getMessage());
        return 0;
    }
}