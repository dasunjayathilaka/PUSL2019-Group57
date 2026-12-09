<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

$status = $_GET['status'] ?? '';
$sql = "SELECT p.*, cat.category_name,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposals,
               (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.status = 'pending') AS new_proposals,
               f.full_name AS freelancer_name, a.agreed_amount, a.payment_status, a.progress_percent
        FROM projects p
        JOIN ai_categories cat ON cat.category_id = p.category_id
        LEFT JOIN assignments a ON a.project_id = p.project_id
        LEFT JOIN freelancers f ON f.freelancer_id = a.freelancer_id
        WHERE p.client_id = ?";
$params = [$cid];
if ($status !== '') { $sql .= ' AND p.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY p.posted_at DESC';
$projects = db_all($sql, $params);

$pageTitle = 'My projects';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>My projects</h1><p>Open a project to review proposals and track progress.</p></div>
    <a class="btn btn-primary" href="post_project.php">+ Post a project</a>
</div>

<div class="tabs">
    <?php foreach (['' => 'All', 'open' => 'Open', 'in_progress' => 'In progress', 'disputed' => 'Disputed', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $k => $label): ?>
        <a class="<?= $status === $k ? 'active' : '' ?>" href="?status=<?= e($k) ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-wrap">
    <table>
        <thead><tr><th>Project</th><th>Category</th><th class="num">Budget</th><th class="num">Proposals</th><th>Freelancer</th><th>Progress</th><th>Payment</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($projects as $p): ?>
            <tr>
                <td><a href="project.php?id=<?= (int) $p['project_id'] ?>"><?= e($p['title']) ?></a><br><small>posted <?= fmt_date($p['posted_at']) ?> &middot; due <?= fmt_date($p['deadline']) ?></small></td>
                <td><?= e($p['category_name']) ?></td>
                <td class="num"><?= money($p['budget_min']) ?> - <?= money($p['budget_max']) ?></td>
                <td class="num"><?= (int) $p['proposals'] ?><?= $p['new_proposals'] ? ' <span class="badge badge-blue">' . (int) $p['new_proposals'] . ' new</span>' : '' ?></td>
                <td><?= e($p['freelancer_name'] ?? '-') ?></td>
                <td><?= $p['progress_percent'] !== null ? progress_bar((int) $p['progress_percent']) : '-' ?></td>
                <td><?= $p['payment_status'] ? badge($p['payment_status']) : '-' ?></td>
                <td><?= badge($p['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$projects): ?><tr><td colspan="8" class="muted">No projects here.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
