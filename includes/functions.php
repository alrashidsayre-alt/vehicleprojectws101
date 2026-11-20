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

    if (!ctype_digit($data['year']) || $data['year'] < 1950 || $data['year'] > date('Y') + 1) {
        $errors['year'] = 'Enter a valid year.';
    }

    if (!is_numeric($data['current_mileage']) || $data['current_mileage'] < 0) {
        $errors['current_mileage'] = 'Mileage must be a positive number.';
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