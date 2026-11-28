<?php

define('BASE_URL', '/vehicleprojectws101/');

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/error.log');
error_reporting(E_ALL);

$dbHost = 'localhost';
$dbName = 'autotrack';
$dbUser = 'root';
$dbPassword = '';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $exception) {
    require_once __DIR__ . '/../includes/functions.php';
    write_log('Database connection failed: ' . $exception->getMessage());
    exit('The system is temporarily unavailable. Please try again later.');
}