<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

$summary = db_one('SELECT * FROM vw_freelancer_project_summary WHERE freelancer_id = ?', [$fid]);
$profile = db_one('SELECT headline, availability, avg_rating, bio FROM freelancers WHERE freelancer_id = ?', [$fid]);
$skillCount = (int) db_value('SELECT COUNT(*) FROM freelancer_skills WHERE freelancer_id = ?', [$fid]);

$activeWork = db_all("SELECT a.assignment_id, a.due_date, a.progress_percent, a.status, a.agreed_amount, a.amount_paid,
                             p.title, c.display_name AS client_name
                      FROM assignments a
                      JOIN projects p ON p.project_id = a.project_id
                      JOIN clients c  ON c.client_id = p.client_id
                      WHERE a.freelancer_id = ? AND a.status IN ('active','submitted')
                      ORDER BY a.due_date", [$fid]);

// Open projects ranked by how well they match this freelancer's skills (UDF)
$recommended = db_all("SELECT * FROM (
                           SELECT v.project_id, v.title, v.category_name, v.budget_min, v.budget_max, v.deadline, v.posted_at,
                                  fn_skill_match_percent(?, v.project_id) AS match_percent
                           FROM vw_open_projects v
                           WHERE NOT EXISTS (SELECT 1 FROM proposals pr WHERE pr.project_id = v.project_id AND pr.freelancer_id = ?)
                       ) ranked
                       WHERE match_percent > 0
                       ORDER BY match_percent DESC, posted_at DESC
                       LIMIT 5", [$fid, $fid]);

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Hello, <?= e($me['name']) ?></h1><p><?= e($profile['headline']) ?> &middot; <?= badge($profile['availability']) ?></p></div>
    <a class="btn btn-primary" href="projects.php">Find projects</a>
</div>

<?php if ($skillCount === 0 || empty($profile['bio'])): ?>
    <div class="alert alert-info">Complete your <a href="profile.php">profile</a> and add <a href="skills.php">skills</a> so clients can find you and you get better project matches.</div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Total earnings (net)</div><div class="value"><?= money($summary['total_earnings']) ?></div></div>
    <div class="card stat"><div class="label">Active projects</div><div class="value"><?= (int) $summary['active_assignments'] ?></div></div>
    <div class="card stat"><div class="label">Completed</div><div class="value"><?= (int) $summary['completed_assignments'] ?></div></div>
    <div class="card stat"><div class="label">Rating</div><div class="value" style="font-size:1.15rem"><?= stars($profile['avg_rating']) ?></div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Current work</h2>
        <table>
            <thead><tr><th>Project</th><th>Due</th><th>Progress</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($activeWork as $w): ?>
                <tr><td><?= e($w['title']) ?><br><small><?= e($w['client_name']) ?></small></td>
                    <td><?= fmt_date($w['due_date']) ?></td><td><?= progress_bar((int) $w['progress_percent']) ?></td><td><?= badge($w['status']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$activeWork): ?><tr><td colspan="4" class="muted">No active work. <a href="projects.php">Browse projects</a>.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <p><a href="assignments.php">Manage my work &rarr;</a></p>
    </div>
    <div class="card">
        <h2>Recommended for you</h2>
        <table>
            <thead><tr><th>Project</th><th class="num">Budget</th><th class="num">Match</th></tr></thead>
            <tbody>
            <?php foreach ($recommended as $r): ?>
                <tr><td><a href="project.php?id=<?= (int) $r['project_id'] ?>"><?= e($r['title']) ?></a><br><small><?= e($r['category_name']) ?></small></td>
                    <td class="num"><?= money($r['budget_min']) ?>-<?= money($r['budget_max']) ?></td>
                    <td class="num"><strong><?= (float) $r['match_percent'] ?>%</strong></td></tr>
            <?php endforeach; ?>
            <?php if (!$recommended): ?><tr><td colspan="3" class="muted">Add more skills to get recommendations.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
