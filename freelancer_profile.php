<?php
require_once __DIR__ . '/includes/auth.php';

$id = input_int('id');
$f = db_one("SELECT f.*, u.account_status, u.created_at
             FROM freelancers f JOIN users u ON u.user_id = f.freelancer_id
             WHERE f.freelancer_id = ?", [$id]);
if (!$f || $f['account_status'] !== 'active') {
    flash('error', 'Freelancer not found.');
    redirect(BASE_URL . '/index.php');
}

$skills = db_all("SELECT s.skill_name, c.category_name, fs.proficiency_level, fs.years_experience
                  FROM freelancer_skills fs
                  JOIN ai_skills s     ON s.skill_id = fs.skill_id
                  JOIN ai_categories c ON c.category_id = s.category_id
                  WHERE fs.freelancer_id = ?
                  ORDER BY FIELD(fs.proficiency_level,'expert','advanced','intermediate','beginner'), s.skill_name", [$id]);

$services = db_all("SELECT s.service_name, fs.service_rate, fs.delivery_days, fs.notes
                    FROM freelancer_services fs JOIN ai_services s ON s.service_id = fs.service_id
                    WHERE fs.freelancer_id = ? ORDER BY s.service_name", [$id]);

$summary = db_one('SELECT * FROM vw_freelancer_project_summary WHERE freelancer_id = ?', [$id]);

$reviews = db_all("SELECT r.rating, r.comment, r.created_at, c.display_name, p.title
                   FROM reviews r
                   JOIN assignments a ON a.assignment_id = r.assignment_id
                   JOIN projects p    ON p.project_id = a.project_id
                   JOIN clients c     ON c.client_id = r.reviewer_id
                   WHERE r.reviewee_id = ? AND r.reviewer_role = 'client'
                   ORDER BY r.created_at DESC", [$id]);

$pageTitle = $f['full_name'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e($f['full_name']) ?></h1>
        <p><?= e($f['headline']) ?> &middot; <?= e($f['city'] ? $f['city'] . ', ' : '') . e($f['country']) ?></p>
    </div>
    <div><?= badge($f['availability']) ?></div>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Rating</div><div class="value" style="font-size:1.2rem"><?= stars($f['avg_rating']) ?></div></div>
    <div class="card stat"><div class="label">Hourly rate</div><div class="value"><?= money($f['hourly_rate']) ?></div></div>
    <div class="card stat"><div class="label">Completed projects</div><div class="value"><?= (int) $summary['completed_assignments'] ?></div></div>
    <div class="card stat"><div class="label">Experience</div><div class="value"><?= (int) $f['experience_years'] ?> yrs</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>About</h2>
        <p><?= nl2br(e($f['bio'] ?: 'No bio yet.')) ?></p>
        <h2>Skills</h2>
        <table>
            <thead><tr><th>Skill</th><th>Area</th><th>Level</th><th class="num">Years</th></tr></thead>
            <tbody>
            <?php foreach ($skills as $s): ?>
                <tr><td><?= e($s['skill_name']) ?></td><td><?= e($s['category_name']) ?></td>
                    <td><?= e(ucfirst($s['proficiency_level'])) ?></td><td class="num"><?= (int) $s['years_experience'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card">
        <h2>Services offered</h2>
        <table>
            <thead><tr><th>Service</th><th class="num">Price</th><th class="num">Delivery</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr><td><?= e($s['service_name']) ?><br><small><?= e($s['notes']) ?></small></td>
                    <td class="num"><?= money($s['service_rate']) ?></td><td class="num"><?= (int) $s['delivery_days'] ?> days</td></tr>
            <?php endforeach; ?>
            <?php if (!$services): ?><tr><td colspan="3" class="muted">No services listed.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <h2 style="margin-top:1.25rem">Client reviews</h2>
        <?php foreach ($reviews as $r): ?>
            <p><?= stars($r['rating']) ?> <strong><?= e($r['display_name']) ?></strong> <small>on <?= e($r['title']) ?>, <?= fmt_date($r['created_at']) ?></small><br>
               <?= e($r['comment']) ?></p>
        <?php endforeach; ?>
        <?php if (!$reviews): ?><p class="muted">No reviews yet.</p><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
