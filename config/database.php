<?php

$host = 'localhost';
$dbName = 'autotrack';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbName;charset=utf8mb4",
        $username,
        $password,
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