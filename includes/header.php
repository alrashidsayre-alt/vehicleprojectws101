<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Musang AutoTrack') ?> | Musang AutoTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:ital,wght@0,600;0,800;1,800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/css/style.css">
</head>
<body class="<?= is_logged_in() ? 'app-bg' : '' ?>">
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="<?= e(BASE_URL) ?>index.php">
                <img src="<?= e(BASE_URL) ?>assets/images/logo.png" alt="Musang Car Repair Shop">
            </a>
            <nav class="main-nav">
                <?php if (is_logged_in()): ?>
                    <a href="<?= e(BASE_URL) ?>pages/dashboard.php"><?= icon('dashboard') ?> Dashboard</a>
                    <?php if (current_user_role() === 'client'): ?>
                        <a href="<?= e(BASE_URL) ?>pages/my_vehicles.php"><?= icon('car') ?> My Vehicles</a>
                    <?php else: ?>
                        <a href="<?= e(BASE_URL) ?>pages/vehicles/index.php"><?= icon('car') ?> Vehicles</a>
                        <a href="<?= e(BASE_URL) ?>pages/services/index.php"><?= icon('wrench') ?> Services</a>
                    <?php endif; ?>
                    <?php if (current_user_role() === 'admin'): ?>
                        <a href="<?= e(BASE_URL) ?>pages/service_types/index.php"><?= icon('tag') ?> Service Types</a>
                        <a href="<?= e(BASE_URL) ?>pages/users/index.php"><?= icon('users') ?> Users</a>
                    <?php endif; ?>
                    <span class="nav-user">
                        <?= icon('user') ?> <?= e(current_user_name()) ?>
                        <span class="role-badge"><?= e(current_user_role()) ?></span>
                    </span>
                    <a class="nav-logout" href="<?= e(BASE_URL) ?>pages/logout.php"><?= icon('logout') ?> Logout</a>
                <?php else: ?>
                    <a href="<?= e(BASE_URL) ?>pages/login.php"><?= icon('login') ?> Login</a>
                    <a href="<?= e(BASE_URL) ?>pages/register.php"><?= icon('user-plus') ?> Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="page">