<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

$statement = $pdo->query('SELECT plate_number, owner_name FROM vehicles');

foreach ($statement->fetchAll() as $vehicle) {
    echo '<p>' . e($vehicle['plate_number']) . ' - ' . e($vehicle['owner_name']) . '</p>';
}