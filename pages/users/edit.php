<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId) {
    redirect('index.php?status=notfound');
}

if ($userId === current_user_id()) {
    redirect('index.php?status=self');
}

try {
    $select = $pdo->prepare('SELECT user_id, full_name, username, email, role FROM users WHERE user_id = :id');
    $select->execute(['id' => $userId]);
    $user = $select->fetch();
} catch (PDOException $exception) {
    write_log('Load user failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}

if (!$user) {
    redirect('index.php?status=notfound');
}

$errors = [];
$role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = clean_input($_POST['role'] ?? '');

    if (!in_array($role, ['admin', 'staff', 'client'], true)) {
        $errors['role'] = 'Select a valid role.';
    }

    if (empty($errors)) {
        try {
            $update = $pdo->prepare('UPDATE users SET role = :role WHERE user_id = :id');
            $update->execute(['role' => $role, 'id' => $userId]);

            write_activity_log('Role changed: ' . $user['username'] . ' -> ' . $role);
            redirect('index.php?status=updated');
        } catch (PDOException $exception) {
            write_log('Update user role failed: ' . $exception->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Change Role';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Change Role</h1>

<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<p><strong><?= e($user['full_name']) ?></strong> (<?= e($user['username']) ?>) &middot; <?= e($user['email']) ?></p>

<form method="post" action="edit.php?id=<?= (int) $userId ?>">
    <label>Role</label>
    <select name="role">
        <?php foreach (['staff', 'admin', 'client'] as $option): ?>
            <option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error"><?= e($errors['role'] ?? '') ?></span>

    <button type="submit"><?= icon('edit') ?> Update Role</button>
    <a href="index.php">Cancel</a>
</form>

<?php require $basePath . 'includes/footer.php'; ?>