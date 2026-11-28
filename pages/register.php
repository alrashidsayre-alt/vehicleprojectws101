<?php
require_once '../includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$old = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $field => $value) {
        $old[$field] = clean_input($_POST[$field] ?? '');
    }

    $passwordInput = $_POST['password'] ?? '';
    $confirmInput = $_POST['confirm_password'] ?? '';

    $errors = validate_registration($old + [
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
                'role'          => 'client',
            ]);

            write_activity_log('User registered: ' . $old['username']);
            redirect('login.php?status=registered');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors['username'] = 'That username or email is already taken.';
            } else {
                write_log('Registration failed: ' . $exception->getMessage());
                $errors['general'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
$basePath = '../';
require $basePath . 'includes/header.php';
?>
<div class="auth-card">
    <h1>Create account</h1>
        <p class="auth-sub">Create a client account to view your vehicles and their service history.</p>

    <?php if (isset($errors['general'])): ?>
        <p class="error"><?= e($errors['general']) ?></p>
    <?php endif; ?>

    <form method="post" action="register.php">
        <label>Full Name</label>
        <input type="text" name="full_name" value="<?= e($old['full_name']) ?>">
        <span class="error"><?= e($errors['full_name'] ?? '') ?></span>

        <label>Username</label>
        <input type="text" name="username" value="<?= e($old['username']) ?>">
        <span class="error"><?= e($errors['username'] ?? '') ?></span>

        <label>Email</label>
        <input type="text" name="email" value="<?= e($old['email']) ?>">
        <span class="error"><?= e($errors['email'] ?? '') ?></span>

        <label>Password</label>
        <input type="password" name="password">
        <span class="error"><?= e($errors['password'] ?? '') ?></span>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password">
        <span class="error"><?= e($errors['confirm_password'] ?? '') ?></span>

        <div class="auth-actions">
            <button type="submit"><?= icon('user-plus') ?> Register</button>
            <a href="login.php">Already have an account?</a>
        </div>
    </form>
</div>
<?php require $basePath . 'includes/footer.php'; ?>