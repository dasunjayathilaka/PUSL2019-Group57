<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Hire AI talent';

$stats = db_one("
    SELECT (SELECT COUNT(*) FROM freelancers)                      AS freelancers,
           (SELECT COUNT(*) FROM clients)                          AS clients,
           (SELECT COUNT(*) FROM projects WHERE status = 'open')   AS open_projects,
           (SELECT COUNT(*) FROM projects WHERE status = 'completed') AS completed_projects");

$categories = db_all("
    SELECT c.category_name, c.description, COUNT(p.project_id) AS projects
    FROM ai_categories c
    LEFT JOIN projects p ON p.category_id = c.category_id
    WHERE c.is_active = 1
    GROUP BY c.category_id, c.category_name, c.description
    ORDER BY c.category_id");

$openProjects = db_all('SELECT * FROM vw_open_projects ORDER BY posted_at DESC LIMIT 6');

$topFreelancers = db_all("
    SELECT f.freelancer_id, f.full_name, f.headline, f.country, f.avg_rating, f.hourly_rate
    FROM freelancers f JOIN users u ON u.user_id = f.freelancer_id
    WHERE u.account_status = 'active'
    ORDER BY f.avg_rating DESC, f.experience_years DESC
    LIMIT 4");

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Find the right AI expert for your next project</h1>
    <p>Post machine learning, NLP, computer vision and generative AI projects, compare proposals from vetted freelancers and manage delivery and payments in one place.</p>
    <?php if (!current_user()): ?>
        <a class="btn btn-primary" style="background:#fff;color:#4f46e5" href="register.php?role=client">Post a project</a>
        <a class="btn btn-ghost" href="register.php?role=freelancer">Work as a freelancer</a>
    <?php else: ?>
        <a class="btn btn-primary" style="background:#fff;color:#4f46e5" href="<?= role_home(current_user()['role']) ?>">Go to my dashboard</a>
    <?php endif; ?>
</section>

<div class="grid grid-4">
    <div class="card stat"><div class="label">AI freelancers</div><div class="value"><?= (int) $stats['freelancers'] ?></div></div>
    <div class="card stat"><div class="label">Clients</div><div class="value"><?= (int) $stats['clients'] ?></div></div>
    <div class="card stat"><div class="label">Open projects</div><div class="value"><?= (int) $stats['open_projects'] ?></div></div>
    <div class="card stat"><div class="label">Projects delivered</div><div class="value"><?= (int) $stats['completed_projects'] ?></div></div>
</div>

<div class="card">
    <h2>AI areas we cover</h2>
    <div class="grid grid-3">
        <?php foreach ($categories as $c): ?>
            <div>
                <h3><?= e($c['category_name']) ?> <small>(<?= (int) $c['projects'] ?> projects)</small></h3>
                <p class="muted" style="margin:0"><?= e($c['description']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card" id="projects">
    <h2>Latest open projects</h2>
    <?php if (!$openProjects): ?>
        <p class="muted">No open projects right now.</p>
    <?php endif; ?>
    <div class="grid grid-2">
        <?php foreach ($openProjects as $p): ?>
            <div class="card" style="margin:0">
                <h3><?= e($p['title']) ?></h3>
                <p class="muted" style="margin:.2rem 0"><?= e($p['category_name']) ?> &middot; <?= e($p['client_name']) ?></p>
                <p><?= e(mb_strimwidth($p['description'], 0, 140, '...')) ?></p>
                <p><strong><?= money($p['budget_min']) ?> - <?= money($p['budget_max']) ?></strong>
                   <small>&middot; deadline <?= fmt_date($p['deadline']) ?> &middot; <?= (int) $p['proposal_count'] ?> proposals</small></p>
                <?php foreach (array_filter(explode(', ', (string) $p['required_skills'])) as $skill): ?>
                    <span class="chip"><?= e($skill) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <h2>Top rated freelancers</h2>
    <div class="grid grid-4">
        <?php foreach ($topFreelancers as $f): ?>
            <div>
                <h3><a href="freelancer_profile.php?id=<?= (int) $f['freelancer_id'] ?>"><?= e($f['full_name']) ?></a></h3>
                <p class="muted" style="margin:0"><?= e($f['headline']) ?></p>
                <p style="margin:.2rem 0"><?= stars($f['avg_rating']) ?></p>
                <small><?= e($f['country']) ?> &middot; <?= money($f['hourly_rate']) ?>/hr</small>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
