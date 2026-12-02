<?php
require_once '../includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$status = $_GET['status'] ?? '';
$next = safe_return_url($_POST['next'] ?? $_GET['next'] ?? '');
$username = clean_input($_COOKIE['remembered_username'] ?? '');
$remember = isset($_COOKIE['remembered_username']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean_input($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($username === '' || $passwordInput === '') {
        $errors['general'] = 'Enter your username and password.';
    } else {
        try {
            $select = $pdo->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE username = :username');
            $select->execute(['username' => $username]);
            $user = $select->fetch();

            if ($user && password_verify($passwordInput, $user['password_hash'])) {
                login_user($user);

                if ($remember) {
                    setcookie('remembered_username', $username, time() + 60 * 60 * 24 * 30, '/');
                } else {
                    setcookie('remembered_username', '', time() - 3600, '/');
                }

                write_activity_log('Login: ' . $username);
                redirect($next);
            }

            write_activity_log('Failed login attempt: ' . $username);
            $errors['general'] = 'Invalid username or password.';
        } catch (PDOException $exception) {
            write_log('Login failed: ' . $exception->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = 'Login';
$basePath = '../';
require $basePath . 'includes/header.php';
?>
<div class="auth-card">
    <h1>Welcome back</h1>
    <p class="auth-sub">Log in to manage vehicles and service records.</p>

    <?php if ($status === 'registered'): ?>
        <div class="success">Account created. You can log in now.</div>
    <?php elseif ($status === 'loggedout'): ?>
        <div class="success">You have been logged out.</div>
    <?php elseif ($status === 'expired'): ?>
        <div class="error">Your session expired after 30 minutes of inactivity. Log in again to continue where you left off.</div>
    <?php endif; ?>

    <?php if (isset($errors['general'])): ?>
        <p class="error"><?= e($errors['general']) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <label>Username</label>
        <input type="text" name="username" value="<?= e($username) ?>">

        <label>Password</label>
        <input type="password" name="password">

        <label class="checkbox-label">
            <input type="checkbox" name="remember" <?= $remember ? 'checked' : '' ?>> Remember my username
        </label>

        <div class="auth-actions">
            <button type="submit"><?= icon('login') ?> Login</button>
            <a href="register.php">Create an account</a>
        </div>
    </form>
</div>
<?php require $basePath . 'includes/footer.php'; ?>