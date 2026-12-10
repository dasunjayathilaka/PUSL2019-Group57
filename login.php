<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(role_home(current_user()['role']));
}

$email = '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = post('email');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Enter your email and password.';
    } else {
        $error = attempt_login($email, $password);
        if ($error === null) {
            flash('success', 'Welcome back, ' . current_user()['name'] . '!');
            redirect(role_home(current_user()['role']));
        }
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="card auth-card">
    <h1>Log in</h1>
    <p class="muted">Access your freelancer, client, admin or manager account.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button class="btn btn-primary" type="submit" style="width:100%">Log in</button>
    </form>
    <p>New here? <a href="register.php">Create an account</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
