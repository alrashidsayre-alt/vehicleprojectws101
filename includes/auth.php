<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function current_user_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function current_user_name(): string
{
    return $_SESSION['full_name'] ?? '';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect(BASE_URL . 'pages/login.php');
    }
}

function require_roles(array $roles): void
{
    require_login();

    if (!in_array(current_user_role(), $roles, true)) {
        redirect(BASE_URL . 'pages/dashboard.php?status=forbidden');
    }
}

function require_role(string $role): void
{
    require_roles([$role]);
}

function require_staff(): void
{
    require_roles(['admin', 'staff']);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}