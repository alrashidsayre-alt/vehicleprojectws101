<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_login();

$keyword = clean_input($_GET['keyword'] ?? '');
$typeFilter = clean_input($_GET['service_type_id'] ?? '');

try {
    $records = get_service_records($pdo, $keyword, $typeFilter);
} catch (PDOException $exception) {
    write_log('Export service records failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}

write_activity_log('CSV exported by ' . current_user_name() . ' (' . count($records) . ' rows)');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="service_records_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Date', 'Plate Number', 'Vehicle', 'Service', 'Mechanic', 'Mileage', 'Cost', 'Next Due'], ',', '"', '');

foreach ($records as $record) {
    fputcsv($output, [
        $record['service_date'],
        $record['plate_number'],
        $record['make'] . ' ' . $record['model'],
        $record['type_name'],
        $record['mechanic'],
        $record['mileage'],
        $record['cost'],
        $record['next_due_date'] ?? '',
    ], ',', '"', '');
}

fclose($output);
exit;