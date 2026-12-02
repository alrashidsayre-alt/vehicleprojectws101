<?php
require_once '../includes/auth.php';
require_login();

http_response_code(403);

$audiences = [
    'admin'  => 'administrators',
    'staff'  => 'shop staff',
    'client' => 'client accounts',
];

$needed = array_filter(
    explode(',', $_GET['need'] ?? ''),
    fn ($role) => isset($audiences[$role])
);
$names = array_map(fn ($role) => $audiences[$role], $needed);
$requirement = empty($names) ? 'accounts with more access' : implode(' and ', $names);

$pageTitle = 'Access Denied';
$basePath = '../';
require $basePath . 'includes/header.php';
?>
<div class="state-box state-denied">
    <div class="state-icon"><?= icon('lock', 28) ?></div>
    <h2>You do not have access to this page</h2>
    <p>
        This page is only for <?= e($requirement) ?>. You are signed in as
        <?= e(current_user_name()) ?> (<?= e(current_user_role()) ?>).
        If you think this is a mistake, ask an administrator to update your role.
    </p>
    <a class="btn btn-gold" href="dashboard.php"><?= icon('dashboard') ?> Back to dashboard</a>
</div>
<?php require $basePath . 'includes/footer.php'; ?>