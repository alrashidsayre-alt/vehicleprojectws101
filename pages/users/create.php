<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_role('admin');

$errors = [];
$old = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'role'      => 'staff',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $passwordInput = $_POST['password'] ?? '';
    $confirmInput = $_POST['confirm_password'] ?? '';

    $errors = validate_admin_user($old + [
        'password'         => $passwordInput,
        'confirm_password' => $confirmInput,
    ]);

    if (empty($errors)) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO users (full_name, username, email, password_hash, role)
                 VALUES (:full_name, :username, :email, :password_hash, :role)'
            );
            $insert->execute([
                'full_name'     => $old['full_name'],
                'username'      => $old['username'],
                'email'         => $old['email'],
                'password_hash' => password_hash($passwordInput, PASSWORD_DEFAULT),
                'role'          => $old['role'],
            ]);

            write_activity_log('User created by admin: ' . $old['username'] . ' (' . $old['role'] . ')');
            redirect('index.php?status=created');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['username'] = 'That username or email is already taken.';
            } else {
                write_log('Create user failed: ' . $exception->getMessage());
                $errors['general'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add User';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<h1>Add User</h1>

<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<form method="post" action="create.php">
    <label>Full Name</label>
    <input type="text" name="full_name" value="<?= e($old['full_name']) ?>">
    <span class="error"><?= e($errors['full_name'] ?? '') ?></span>

    <label>Username</label>
    <input type="text" name="username" value="<?= e($old['username']) ?>">
    <span class="error"><?= e($errors['username'] ?? '') ?></span>

    <label>Email</label>
    <input type="text" name="email" value="<?= e($old['email']) ?>">
    <span class="error"><?= e($errors['email'] ?? '') ?></span>

    <label>Role</label>
    <select name="role">
        <?php foreach (['staff', 'admin', 'client'] as $role): ?>
            <option value="<?= e($role) ?>" <?= $old['role'] === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
        <?php endforeach; ?>
    </select>
    <span class="error"><?= e($errors['role'] ?? '') ?></span>

    <label>Password</label>
    <input type="password" name="password">
    <span class="error"><?= e($errors['password'] ?? '') ?></span>

    <label>Confirm Password</label>
    <input type="password" name="confirm_password">
    <span class="error"><?= e($errors['confirm_password'] ?? '') ?></span>

    <button type="submit"><?= icon('user-plus') ?> Create User</button>
    <a href="index.php">Cancel</a>
</form>

<?php require $basePath . 'includes/footer.php'; ?>