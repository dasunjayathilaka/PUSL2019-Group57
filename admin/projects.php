<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

/* ---------------- actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $projectId = input_int('project_id');
    try {
        $project = db_one('SELECT status FROM projects WHERE project_id = ?', [$projectId]);
        if (post('action') === 'cancel' && $project) {
            if ($project['status'] === 'open') {
                db_exec("UPDATE projects SET status = 'cancelled' WHERE project_id = ?", [$projectId]);
                db_exec("UPDATE proposals SET status = 'rejected' WHERE project_id = ? AND status IN ('pending','shortlisted')", [$projectId]);
            } elseif (in_array($project['status'], ['in_progress', 'disputed'], true)) {
                // trigger trg_assignments_after_update sets the project to cancelled
                db_exec("UPDATE assignments SET status = 'cancelled' WHERE project_id = ?", [$projectId]);
            } else {
                throw new RuntimeException('Completed or cancelled projects cannot be cancelled.');
            }
            flash('success', "Project #{$projectId} cancelled.");
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('projects.php?id=' . $projectId);
}

/* ---------------- detail view ---------------- */
$detail = null;
if (isset($_GET['id'])) {
    $id = input_int('id');
    $detail = db_one("SELECT p.*, c.display_name AS client_name, cat.category_name
                      FROM projects p
                      JOIN clients c ON c.client_id = p.client_id
                      JOIN ai_categories cat ON cat.category_id = p.category_id
                      WHERE p.project_id = ?", [$id]);
    if ($detail) {
        $requirements = db_all('SELECT * FROM project_requirements WHERE project_id = ? ORDER BY requirement_no', [$id]);
        $skills = db_all('SELECT s.skill_name, ps.min_proficiency FROM project_skills ps JOIN ai_skills s ON s.skill_id = ps.skill_id WHERE ps.project_id = ?', [$id]);
        $proposals = db_all('SELECT pr.*, f.full_name FROM proposals pr JOIN freelancers f ON f.freelancer_id = pr.freelancer_id WHERE pr.project_id = ? ORDER BY pr.submitted_at', [$id]);
        $payment = db_one('SELECT * FROM vw_project_payment_summary WHERE project_id = ?', [$id]);
        $history = db_all('SELECT * FROM project_status_history WHERE project_id = ? ORDER BY changed_at, history_id', [$id]);
    }
}

/* ---------------- list ---------------- */
$status   = $_GET['status'] ?? '';
$category = input_int('category');
$q        = trim($_GET['q'] ?? '');

$sql = "SELECT p.project_id, p.title, p.status, p.budget_min, p.budget_max, p.deadline, p.posted_at,
               c.display_name AS client_name, cat.category_name,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposals,
               f.full_name AS freelancer_name, a.progress_percent
        FROM projects p
        JOIN clients c         ON c.client_id = p.client_id
        JOIN ai_categories cat ON cat.category_id = p.category_id
        LEFT JOIN assignments a ON a.project_id = p.project_id
        LEFT JOIN freelancers f ON f.freelancer_id = a.freelancer_id
        WHERE 1 = 1";
$params = [];
if ($status !== '') { $sql .= ' AND p.status = ?'; $params[] = $status; }
if ($category)      { $sql .= ' AND p.category_id = ?'; $params[] = $category; }
if ($q !== '')      { $sql .= ' AND (p.title LIKE ? OR c.display_name LIKE ?)'; array_push($params, "%$q%", "%$q%"); }
$sql .= ' ORDER BY p.posted_at DESC';
$projects = db_all($sql, $params);
$categories = db_all('SELECT category_id AS id, category_name AS name FROM ai_categories ORDER BY category_name');

$pageTitle = 'Projects';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Projects</h1><p>Monitor all projects and their progress.</p></div></div>

<?php if ($detail): ?>
<div class="card">
    <div class="page-head" style="margin-bottom:.5rem">
        <div><h2 style="margin:0">#<?= (int) $detail['project_id'] ?> <?= e($detail['title']) ?> <?= badge($detail['status']) ?></h2>
             <p><?= e($detail['category_name']) ?> &middot; client <?= e($detail['client_name']) ?> &middot; posted <?= fmt_date($detail['posted_at']) ?></p></div>
        <?php if (in_array($detail['status'], ['open', 'in_progress', 'disputed'], true)): ?>
        <form method="post"><?= csrf_field() ?>
            <input type="hidden" name="project_id" value="<?= (int) $detail['project_id'] ?>">
            <button class="btn btn-danger btn-sm" name="action" value="cancel" data-confirm="Cancel this project?">Cancel project</button>
        </form>
        <?php endif; ?>
    </div>
    <p><?= nl2br(e($detail['description'])) ?></p>
    <div class="grid grid-3">
        <div>
            <h3>Budget &amp; deadline</h3>
            <p><?= money($detail['budget_min']) ?> - <?= money($detail['budget_max']) ?> (<?= e($detail['budget_type']) ?>)<br>Deadline <?= fmt_date($detail['deadline']) ?></p>
            <h3>Required skills</h3>
            <?php foreach ($skills as $s): ?><span class="chip"><?= e($s['skill_name']) ?> &ge; <?= e($s['min_proficiency']) ?></span><?php endforeach; ?>
        </div>
        <div>
            <h3>Requirements</h3>
            <ol style="padding-left:1.1rem;margin:0">
            <?php foreach ($requirements as $r): ?><li><?= e($r['requirement_text']) ?> <small>(<?= e($r['priority']) ?>)</small></li><?php endforeach; ?>
            </ol>
        </div>
        <div>
            <h3>Payment</h3>
            <?php if ($payment): ?>
                <dl class="details" style="grid-template-columns:120px 1fr">
                    <dt>Freelancer</dt><dd><?= e($payment['freelancer_name']) ?></dd>
                    <dt>Agreed</dt><dd><?= money($payment['agreed_amount']) ?></dd>
                    <dt>Paid</dt><dd><?= money($payment['amount_paid']) ?></dd>
                    <dt>Outstanding</dt><dd><?= money($payment['outstanding_amount']) ?></dd>
                    <dt>Status</dt><dd><?= badge($payment['payment_status']) ?></dd>
                </dl>
            <?php else: ?><p class="muted">No freelancer assigned yet.</p><?php endif; ?>
        </div>
    </div>

    <h3 style="margin-top:1rem">Proposals</h3>
    <table>
        <thead><tr><th>#</th><th>Freelancer</th><th class="num">Bid</th><th class="num">Days</th><th>Status</th><th>Submitted</th></tr></thead>
        <tbody>
        <?php foreach ($proposals as $pr): ?>
            <tr><td><?= (int) $pr['proposal_id'] ?></td><td><?= e($pr['full_name']) ?></td><td class="num"><?= money($pr['bid_amount']) ?></td>
                <td class="num"><?= (int) $pr['estimated_days'] ?></td><td><?= badge($pr['status']) ?></td><td><?= fmt_date($pr['submitted_at']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$proposals): ?><tr><td colspan="6" class="muted">No proposals.</td></tr><?php endif; ?>
        </tbody>
    </table>

    <h3 style="margin-top:1rem">Status history (project tracking)</h3>
    <table>
        <thead><tr><th>When</th><th>From</th><th>To</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr><td><?= fmt_date($h['changed_at'], 'd M Y H:i') ?></td><td><?= $h['old_status'] ? badge($h['old_status']) : '-' ?></td>
                <td><?= badge($h['new_status']) ?></td><td><?= e($h['note']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><a href="projects.php">&larr; Back to all projects</a></p>
</div>
<?php endif; ?>

<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>Search</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Title or client"></div>
        <div class="field"><label>Status</label><select name="status"><option value="">All</option>
            <?= options(['open' => 'Open', 'in_progress' => 'In progress', 'completed' => 'Completed', 'disputed' => 'Disputed', 'cancelled' => 'Cancelled'], $status) ?></select></div>
        <div class="field"><label>Category</label><select name="category"><option value="">All</option><?= options($categories, $category) ?></select></div>
        <button class="btn btn-primary">Filter</button>
        <a class="btn btn-ghost" href="projects.php">Reset</a>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Project</th><th>Client</th><th>Category</th><th class="num">Budget</th><th class="num">Bids</th><th>Freelancer</th><th>Progress</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($projects as $p): ?>
            <tr>
                <td><?= (int) $p['project_id'] ?></td>
                <td><a href="projects.php?id=<?= (int) $p['project_id'] ?>"><?= e($p['title']) ?></a><br><small>due <?= fmt_date($p['deadline']) ?></small></td>
                <td><?= e($p['client_name']) ?></td>
                <td><?= e($p['category_name']) ?></td>
                <td class="num"><?= money($p['budget_min']) ?> - <?= money($p['budget_max']) ?></td>
                <td class="num"><?= (int) $p['proposals'] ?></td>
                <td><?= e($p['freelancer_name'] ?? '-') ?></td>
                <td><?= $p['progress_percent'] !== null ? progress_bar((int) $p['progress_percent']) : '-' ?></td>
                <td><?= badge($p['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$projects): ?><tr><td colspan="9" class="muted">No projects match.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
