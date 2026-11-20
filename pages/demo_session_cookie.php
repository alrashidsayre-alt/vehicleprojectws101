<?php
session_start();

$allowedThemes = ['light', 'dark'];

if (isset($_GET['theme']) && in_array($_GET['theme'], $allowedThemes, true)) {
    setcookie('theme', $_GET['theme'], time() + 60 * 60 * 24 * 30, '/');
    $_COOKIE['theme'] = $_GET['theme'];
}

$theme = $_COOKIE['theme'] ?? 'light';
$_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Session and Cookie Demo</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="<?= htmlspecialchars($theme) ?>">
    <h1>Session and Cookie Demo</h1>
    <p>Page visits this session: <?= $_SESSION['visits'] ?></p>
    <p>Current theme (cookie): <?= htmlspecialchars($theme) ?></p>
    <a href="?theme=light">Light</a> | <a href="?theme=dark">Dark</a>
</body>
</html>