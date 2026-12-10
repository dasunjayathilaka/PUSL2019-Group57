<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (post('display_name') === '' || post('country') === '') {
            throw new RuntimeException('Name and country are required.');
        }
        $website = post('website');
        if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Website must be a full URL, e.g. https://example.com');
        }
        db_exec('UPDATE clients SET client_type = ?, display_name = ?, contact_person = ?, phone = ?, country = ?,
                        city = ?, industry = ?, website = ?
                 WHERE client_id = ?',
            [post('client_type') === 'organization' ? 'organization' : 'individual', post('display_name'),
             post('contact_person') ?: null, post('phone') ?: null, post('country'), post('city') ?: null,
             post('industry') ?: null, $website ?: null, $cid]);
        $_SESSION['user']['name'] = post('display_name');
        flash('success', 'Profile updated.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('profile.php');
}

$c = db_one('SELECT c.*, u.email FROM clients c JOIN users u ON u.user_id = c.client_id WHERE c.client_id = ?', [$cid]);

$pageTitle = 'Profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Client profile</h1><p>Your rating from freelancers: <?= stars($c['avg_rating']) ?></p></div></div>

<div class="card" style="max-width:820px">
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-row">
            <div class="field"><label>Account type</label><select name="client_type">
                <?= options(['individual' => 'Individual', 'organization' => 'Organization'], $c['client_type']) ?></select></div>
            <div class="field"><label>Name / organisation</label><input type="text" name="display_name" value="<?= e($c['display_name']) ?>" required></div>
            <div class="field"><label>Email (login)</label><input type="email" value="<?= e($c['email']) ?>" disabled></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Contact person</label><input type="text" name="contact_person" value="<?= e($c['contact_person']) ?>"></div>
            <div class="field"><label>Phone</label><input type="text" name="phone" value="<?= e($c['phone']) ?>"></div>
            <div class="field"><label>Industry</label><input type="text" name="industry" value="<?= e($c['industry']) ?>"></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Country</label><input type="text" name="country" value="<?= e($c['country']) ?>" required></div>
            <div class="field"><label>City</label><input type="text" name="city" value="<?= e($c['city']) ?>"></div>
            <div class="field"><label>Website</label><input type="url" name="website" value="<?= e($c['website']) ?>"></div>
        </div>
        <button class="btn btn-primary">Save profile</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
