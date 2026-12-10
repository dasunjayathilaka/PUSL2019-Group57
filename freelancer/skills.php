<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];
$levels = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'expert' => 'Expert'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        switch (post('action')) {
            case 'save_skill':      // insert or update the proficiency
                if (!isset($levels[post('proficiency_level')])) {
                    throw new RuntimeException('Choose a proficiency level.');
                }
                db_exec('INSERT INTO freelancer_skills (freelancer_id, skill_id, proficiency_level, years_experience)
                         VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE proficiency_level = VALUES(proficiency_level), years_experience = VALUES(years_experience)',
                    [$fid, input_int('skill_id'), post('proficiency_level'), max(0, input_int('years_experience'))]);
                flash('success', 'Skill saved.');
                break;
            case 'remove_skill':
                db_exec('DELETE FROM freelancer_skills WHERE freelancer_id = ? AND skill_id = ?', [$fid, input_int('skill_id')]);
                flash('success', 'Skill removed.');
                break;
            case 'save_service':
                db_exec('INSERT INTO freelancer_services (freelancer_id, service_id, service_rate, delivery_days, notes)
                         VALUES (?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE service_rate = VALUES(service_rate), delivery_days = VALUES(delivery_days), notes = VALUES(notes)',
                    [$fid, input_int('service_id'), (float) post('service_rate'), input_int('delivery_days'), post('notes') ?: null]);
                flash('success', 'Service saved.');
                break;
            case 'remove_service':
                db_exec('DELETE FROM freelancer_services WHERE freelancer_id = ? AND service_id = ?', [$fid, input_int('service_id')]);
                flash('success', 'Service removed.');
                break;
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('skills.php');
}

$mySkills = db_all("SELECT fs.*, s.skill_name, c.category_name
                    FROM freelancer_skills fs
                    JOIN ai_skills s ON s.skill_id = fs.skill_id
                    JOIN ai_categories c ON c.category_id = s.category_id
                    WHERE fs.freelancer_id = ? ORDER BY c.category_name, s.skill_name", [$fid]);

$allSkills = db_all("SELECT s.skill_id AS id, CONCAT(c.category_name, ' - ', s.skill_name) AS name
                     FROM ai_skills s JOIN ai_categories c ON c.category_id = s.category_id
                     WHERE c.is_active = 1 ORDER BY c.category_name, s.skill_name");

$myServices = db_all("SELECT fs.*, s.service_name, s.base_price, c.category_name
                      FROM freelancer_services fs
                      JOIN ai_services s ON s.service_id = fs.service_id
                      JOIN ai_categories c ON c.category_id = s.category_id
                      WHERE fs.freelancer_id = ? ORDER BY s.service_name", [$fid]);

$allServices = db_all("SELECT s.service_id AS id, CONCAT(s.service_name, ' (base ', '" . CURRENCY . "', s.base_price, ')') AS name
                       FROM ai_services s JOIN ai_categories c ON c.category_id = s.category_id
                       WHERE c.is_active = 1 ORDER BY s.service_name");

$pageTitle = 'Skills & services';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Skills &amp; services</h1><p>Your skills drive project matching; services are the packages you sell.</p></div></div>

<div class="grid grid-2">
<div class="card">
    <h2>My AI skills (<?= count($mySkills) ?>)</h2>
    <table>
        <thead><tr><th>Skill</th><th>Level</th><th class="num">Years</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($mySkills as $s): ?>
            <tr><td><?= e($s['skill_name']) ?><br><small><?= e($s['category_name']) ?></small></td>
                <td><?= e(ucfirst($s['proficiency_level'])) ?></td><td class="num"><?= (int) $s['years_experience'] ?></td>
                <td><form method="post" class="inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove_skill"><input type="hidden" name="skill_id" value="<?= (int) $s['skill_id'] ?>">
                    <button class="btn btn-sm btn-ghost" data-confirm="Remove this skill?">Remove</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$mySkills): ?><tr><td colspan="4" class="muted">No skills yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <h3 style="margin-top:1rem">Add or update a skill</h3>
    <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="action" value="save_skill">
        <div class="field"><label>Skill</label><select name="skill_id"><?= options($allSkills) ?></select></div>
        <div class="form-row">
            <div class="field"><label>Proficiency</label><select name="proficiency_level"><?= options($levels, 'intermediate') ?></select></div>
            <div class="field"><label>Years</label><input type="number" name="years_experience" min="0" max="60" value="1"></div>
        </div>
        <button class="btn btn-primary">Save skill</button>
    </form>
</div>

<div class="card">
    <h2>Services I offer (<?= count($myServices) ?>)</h2>
    <table>
        <thead><tr><th>Service</th><th class="num">My price</th><th class="num">Days</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($myServices as $s): ?>
            <tr><td><?= e($s['service_name']) ?><br><small><?= e($s['category_name']) ?> &middot; base <?= money($s['base_price']) ?></small></td>
                <td class="num"><?= money($s['service_rate']) ?></td><td class="num"><?= (int) $s['delivery_days'] ?></td>
                <td><form method="post" class="inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove_service"><input type="hidden" name="service_id" value="<?= (int) $s['service_id'] ?>">
                    <button class="btn btn-sm btn-ghost" data-confirm="Remove this service?">Remove</button></form></td></tr>
        <?php endforeach; ?>
        <?php if (!$myServices): ?><tr><td colspan="4" class="muted">No services yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <h3 style="margin-top:1rem">Add or update a service</h3>
    <form method="post"><?= csrf_field() ?>
        <input type="hidden" name="action" value="save_service">
        <div class="field"><label>Service</label><select name="service_id"><?= options($allServices) ?></select></div>
        <div class="form-row">
            <div class="field"><label>My price</label><input type="number" step="0.01" min="1" name="service_rate" required></div>
            <div class="field"><label>Delivery days</label><input type="number" min="1" max="365" name="delivery_days" value="14" required></div>
        </div>
        <div class="field"><label>Notes</label><input type="text" name="notes" maxlength="255"></div>
        <button class="btn btn-primary">Save service</button>
    </form>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
