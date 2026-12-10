<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (post('action') === 'password') {
            $hash = db_value('SELECT password_hash FROM users WHERE user_id = ?', [$fid]);
            $new  = $_POST['new_password'] ?? '';
            if (!password_verify($_POST['current_password'] ?? '', $hash)) {
                throw new RuntimeException('Current password is incorrect.');
            }
            if (strlen($new) < 8 || !preg_match('/[A-Z]/', $new) || !preg_match('/\d/', $new)) {
                throw new RuntimeException('New password needs 8+ characters, an uppercase letter and a number.');
            }
            db_exec('UPDATE users SET password_hash = ? WHERE user_id = ?', [password_hash($new, PASSWORD_DEFAULT), $fid]);
            flash('success', 'Password changed.');
        } else {
            $rate = (float) post('hourly_rate');
            if (post('full_name') === '' || post('headline') === '' || $rate <= 0) {
                throw new RuntimeException('Name, headline and an hourly rate above 0 are required.');
            }
            db_exec('UPDATE freelancers SET full_name = ?, phone = ?, country = ?, city = ?, headline = ?, bio = ?,
                            hourly_rate = ?, experience_years = ?, availability = ?
                     WHERE freelancer_id = ?',
                [post('full_name'), post('phone') ?: null, post('country'), post('city') ?: null, post('headline'),
                 post('bio') ?: null, $rate, max(0, input_int('experience_years')), post('availability'), $fid]);
            $_SESSION['user']['name'] = post('full_name');
            flash('success', 'Profile updated.');
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('profile.php');
}

$f = db_one('SELECT f.*, u.email FROM freelancers f JOIN users u ON u.user_id = f.freelancer_id WHERE f.freelancer_id = ?', [$fid]);

$pageTitle = 'My profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>My profile</h1><p>This is what clients see. <a href="<?= BASE_URL ?>/freelancer_profile.php?id=<?= $fid ?>">View public profile</a></p></div>
</div>

<div class="grid grid-2">
<div class="card">
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-row">
            <div class="field"><label>Full name</label><input type="text" name="full_name" value="<?= e($f['full_name']) ?>" required></div>
            <div class="field"><label>Email (login)</label><input type="email" value="<?= e($f['email']) ?>" disabled></div>
        </div>
        <div class="field"><label>Headline</label><input type="text" name="headline" value="<?= e($f['headline']) ?>" maxlength="150" required></div>
        <div class="field"><label>Bio</label><textarea name="bio" rows="5"><?= e($f['bio']) ?></textarea></div>
        <div class="form-row">
            <div class="field"><label>Hourly rate (<?= CURRENCY ?>)</label><input type="number" step="0.01" min="1" name="hourly_rate" value="<?= e($f['hourly_rate']) ?>" required></div>
            <div class="field"><label>Years of experience</label><input type="number" min="0" max="60" name="experience_years" value="<?= (int) $f['experience_years'] ?>"></div>
            <div class="field"><label>Availability</label><select name="availability">
                <?= options(['available' => 'Available', 'busy' => 'Busy', 'unavailable' => 'Unavailable'], $f['availability']) ?></select></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Country</label><input type="text" name="country" value="<?= e($f['country']) ?>" required></div>
            <div class="field"><label>City</label><input type="text" name="city" value="<?= e($f['city']) ?>"></div>
            <div class="field"><label>Phone</label><input type="text" name="phone" value="<?= e($f['phone']) ?>"></div>
        </div>
        <button class="btn btn-primary">Save profile</button>
    </form>
</div>
<div class="card">
    <h2>Change password</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="field"><label>Current password</label><input type="password" name="current_password" required></div>
        <div class="field"><label>New password</label><input type="password" name="new_password" required></div>
        <button class="btn btn-ghost">Update password</button>
    </form>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
