<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

$status = $_GET['status'] ?? '';
$users = [];
$errorMessage = '';

try {
    $users = $pdo->query(
        'SELECT u.user_id, u.full_name, u.username, u.email, u.role, u.created_at,
                COUNT(v.vehicle_id) AS linked_vehicles
         FROM users u
         LEFT JOIN vehicles v ON v.owner_user_id = u.user_id
         GROUP BY u.user_id
         ORDER BY u.role, u.full_name'
    )->fetchAll();
} catch (PDOException $exception) {
    write_log('List users failed: ' . $exception->getMessage());
    $errorMessage = 'Unable to load users right now.';
}

$messages = [
    'created'  => ['success', 'User created successfully.'],
    'updated'  => ['success', 'User role updated successfully.'],
    'notfound' => ['error', 'User not found.'],
    'self'     => ['error', 'You cannot change your own role.'],
    'error'    => ['error', 'Something went wrong. Please try again.'],
];

$pageTitle = 'Users';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<div class="page-head">
    <h1>Users</h1>
    <a class="btn btn-gold" href="create.php"><?= icon('user-plus') ?> Add User</a>
</div>

<?php if (isset($messages[$status])): ?>
    <div class="<?= e($messages[$status][0]) ?>"><?= e($messages[$status][1]) ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <p class="error"><?= e($errorMessage) ?></p>
<?php endif; ?>

<table>
    <tr>
        <th>Name</th>
        <th>Username</th>
        <th>Email</th>
        <th>Role</th>
        <th>Linked Vehicles</th>
        <th>Joined</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($users as $user): ?>
        <tr>
            <td><?= e($user['full_name']) ?></td>
            <td><?= e($user['username']) ?></td>
            <td><?= e($user['email']) ?></td>
            <td><span class="badge badge-<?= e($user['role']) ?>"><?= e($user['role']) ?></span></td>
            <td><?= (int) $user['linked_vehicles'] ?></td>
            <td><?= e(substr($user['created_at'], 0, 10)) ?></td>
            <td>
                <div class="actions">
                    <a class="btn-icon" href="edit.php?id=<?= (int) $user['user_id'] ?>" title="Change role">
                        <?= icon('edit') ?>
                    </a>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require $basePath . 'includes/footer.php'; ?>