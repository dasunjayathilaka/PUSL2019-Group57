<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

$category = $_GET['category'] ?? '';
$q        = trim($_GET['q'] ?? '');
$minBudget = (float) ($_GET['min_budget'] ?? 0);
$sort     = $_GET['sort'] ?? 'match';

$sql = "SELECT v.*, fn_skill_match_percent(?, v.project_id) AS match_percent,
               EXISTS (SELECT 1 FROM proposals pr WHERE pr.project_id = v.project_id AND pr.freelancer_id = ?) AS already_bid
        FROM vw_open_projects v WHERE 1 = 1";
$params = [$fid, $fid];
if ($category !== '') { $sql .= ' AND v.category_name = ?'; $params[] = $category; }
if ($q !== '')        { $sql .= ' AND (v.title LIKE ? OR v.description LIKE ? OR v.required_skills LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($minBudget > 0)   { $sql .= ' AND v.budget_max >= ?'; $params[] = $minBudget; }
$sql .= $sort === 'budget' ? ' ORDER BY v.budget_max DESC'
      : ($sort === 'newest' ? ' ORDER BY v.posted_at DESC' : ' ORDER BY match_percent DESC, v.posted_at DESC');
$projects = db_all($sql, $params);

$categories = db_all('SELECT category_name AS id, category_name AS name FROM ai_categories WHERE is_active = 1 ORDER BY category_name');

$pageTitle = 'Find projects';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Find AI projects</h1><p><?= count($projects) ?> open projects. Match % compares project requirements with your skills.</p></div></div>

<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>Keyword</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="e.g. chatbot, YOLO"></div>
        <div class="field"><label>Category</label><select name="category"><option value="">All</option><?= options($categories, $category) ?></select></div>
        <div class="field"><label>Budget at least</label><input type="number" name="min_budget" min="0" value="<?= $minBudget ?: '' ?>"></div>
        <div class="field"><label>Sort by</label><select name="sort"><?= options(['match' => 'Best match', 'newest' => 'Newest', 'budget' => 'Highest budget'], $sort) ?></select></div>
        <button class="btn btn-primary">Search</button>
        <a class="btn btn-ghost" href="projects.php">Reset</a>
    </form>
</div>

<?php foreach ($projects as $p): ?>
<div class="card">
    <div class="page-head" style="margin-bottom:.4rem">
        <div>
            <h2 style="margin:0"><a href="project.php?id=<?= (int) $p['project_id'] ?>"><?= e($p['title']) ?></a></h2>
            <p><?= e($p['category_name']) ?> &middot; <?= e($p['client_name']) ?> <?= $p['client_rating'] > 0 ? '(' . number_format((float) $p['client_rating'], 1) . '★)' : '' ?>
               &middot; posted <?= fmt_date($p['posted_at']) ?></p>
        </div>
        <div style="text-align:right">
            <div style="font-size:1.3rem;font-weight:700"><?= (float) $p['match_percent'] ?>% match</div>
            <?= $p['already_bid'] ? badge('submitted') : '' ?>
        </div>
    </div>
    <p style="margin:.25rem 0"><?= e(mb_strimwidth($p['description'], 0, 220, '...')) ?></p>
    <p style="margin:.25rem 0"><strong><?= money($p['budget_min']) ?> - <?= money($p['budget_max']) ?></strong> <small>(<?= e($p['budget_type']) ?>) &middot; deadline <?= fmt_date($p['deadline']) ?> &middot; <?= (int) $p['proposal_count'] ?> proposals</small></p>
    <?php foreach (array_filter(explode(', ', (string) $p['required_skills'])) as $skill): ?><span class="chip"><?= e($skill) ?></span><?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if (!$projects): ?><div class="card muted">No open projects match your search.</div><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
