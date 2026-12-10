<?php

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(role_home(current_user()['role']));
}

$role   = in_array($_GET['role'] ?? $_POST['role'] ?? '', ['freelancer', 'client'], true)
        ? ($_GET['role'] ?? $_POST['role']) : 'freelancer';
$errors = [];
$old    = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = post('email');
    $password = $_POST['password'] ?? '';
    $name     = post('name');
    $country  = post('country');

    // ---- validation ----
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } elseif (db_value('SELECT 1 FROM users WHERE email = ?', [$email])) {
        $errors[] = 'An account with that email already exists.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include an uppercase letter and a number.';
    }
    if ($password !== ($_POST['password_confirm'] ?? '')) {
        $errors[] = 'Passwords do not match.';
    }
    if ($name === '' || $country === '') {
        $errors[] = 'Name and country are required.';
    }
    if ($role === 'freelancer') {
        $rate = (float) post('hourly_rate');
        if ($rate <= 0 || post('headline') === '') {
            $errors[] = 'Freelancers need a headline and an hourly rate above 0.';
        }
    }

    // ---- save ----
    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            db_exec('INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)',
                [$email, password_hash($password, PASSWORD_DEFAULT), $role]);
            $userId = (int) $pdo->lastInsertId();

            if ($role === 'freelancer') {
                db_exec('INSERT INTO freelancers (freelancer_id, full_name, phone, country, city, headline, hourly_rate, experience_years)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$userId, $name, post('phone') ?: null, $country, post('city') ?: null,
                     post('headline'), $rate, max(0, input_int('experience_years'))]);
            } else {
                $type = post('client_type') === 'organization' ? 'organization' : 'individual';
                db_exec('INSERT INTO clients (client_id, client_type, display_name, contact_person, phone, country, city, industry)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$userId, $type, $name, post('contact_person') ?: null, post('phone') ?: null,
                     $country, post('city') ?: null, post('industry') ?: null]);
            }
            $pdo->commit();

            attempt_login($email, $password);
            flash('success', 'Account created. Complete your profile to get started.');
            redirect(role_home($role));
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $errors[] = db_error($ex);
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/includes/header.php';
?>
<div class="card auth-card" style="max-width:620px">
    <h1>Create your account</h1>
    <div class="tabs">
        <a class="<?= $role === 'freelancer' ? 'active' : '' ?>" href="?role=freelancer">I'm a freelancer</a>
        <a class="<?= $role === 'client' ? 'active' : '' ?>" href="?role=client">I'm hiring</a>
    </div>
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="role" value="<?= e($role) ?>">

        <?php if ($role === 'client'): ?>
            <div class="field">
                <label>Account type</label>
                <select name="client_type">
                    <?= options(['individual' => 'Individual', 'organization' => 'Organization'], $old['client_type'] ?? 'individual') ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="form-row">
            <div class="field">
                <label for="name"><?= $role === 'client' ? 'Name / organisation name' : 'Full name' ?></label>
                <input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="field"><label>Password</label><input type="password" name="password" required></div>
            <div class="field"><label>Confirm password</label><input type="password" name="password_confirm" required></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Country</label><input type="text" name="country" value="<?= e($old['country'] ?? 'Sri Lanka') ?>" required></div>
            <div class="field"><label>City</label><input type="text" name="city" value="<?= e($old['city'] ?? '') ?>"></div>
            <div class="field"><label>Phone</label><input type="text" name="phone" value="<?= e($old['phone'] ?? '') ?>"></div>
        </div>

        <?php if ($role === 'freelancer'): ?>
            <div class="field"><label>Headline</label><input type="text" name="headline" placeholder="e.g. Computer Vision Engineer" value="<?= e($old['headline'] ?? '') ?>" required></div>
            <div class="form-row">
                <div class="field"><label>Hourly rate (<?= CURRENCY ?>)</label><input type="number" step="0.01" min="1" name="hourly_rate" value="<?= e($old['hourly_rate'] ?? '') ?>" required></div>
                <div class="field"><label>Years of experience</label><input type="number" min="0" max="60" name="experience_years" value="<?= e($old['experience_years'] ?? '0') ?>"></div>
            </div>
        <?php else: ?>
            <div class="form-row">
                <div class="field"><label>Contact person</label><input type="text" name="contact_person" value="<?= e($old['contact_person'] ?? '') ?>"></div>
                <div class="field"><label>Industry</label><input type="text" name="industry" value="<?= e($old['industry'] ?? '') ?>"></div>
            </div>
        <?php endif; ?>

        <button class="btn btn-primary" type="submit">Create account</button>
        <span class="muted">&nbsp; Already registered? <a href="login.php">Log in</a></span>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
