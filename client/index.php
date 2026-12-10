<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

$summary = db_one('SELECT * FROM vw_client_project_summary WHERE client_id = ?', [$cid]);
$outstanding = db_value("SELECT IFNULL(SUM(v.outstanding_amount),0)
                         FROM vw_project_payment_summary v JOIN projects p ON p.project_id = v.project_id
                         WHERE p.client_id = ? AND v.assignment_status <> 'cancelled'", [$cid]);
$newProposals = (int) db_value("SELECT COUNT(*) FROM proposals pr JOIN projects p ON p.project_id = pr.project_id
                                WHERE p.client_id = ? AND pr.status = 'pending'", [$cid]);

$projects = db_all("SELECT p.project_id, p.title, p.status, p.deadline,
                           (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id AND pr.status IN ('pending','shortlisted')) AS open_bids,
                           a.progress_percent, f.full_name AS freelancer_name
                    FROM projects p
                    LEFT JOIN assignments a ON a.project_id = p.project_id
                    LEFT JOIN freelancers f ON f.freelancer_id = a.freelancer_id
                    WHERE p.client_id = ? AND p.status IN ('open','in_progress','disputed')
                    ORDER BY p.posted_at DESC", [$cid]);

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Welcome, <?= e($me['name']) ?></h1><p>Manage your AI projects, proposals and payments.</p></div>
    <a class="btn btn-primary" href="post_project.php">+ Post a project</a>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Total projects</div><div class="value"><?= (int) $summary['total_projects'] ?></div></div>
    <div class="card stat"><div class="label">New proposals</div><div class="value"><?= $newProposals ?></div></div>
    <div class="card stat"><div class="label">Total spent</div><div class="value"><?= money($summary['total_spent']) ?></div></div>
    <div class="card stat"><div class="label">Outstanding balance</div><div class="value"><?= money($outstanding) ?></div><a class="hint" href="payments.php">Make a payment</a></div>
</div>

<div class="card">
    <h2>Active projects</h2>
    <table>
        <thead><tr><th>Project</th><th>Status</th><th>Freelancer</th><th>Progress</th><th class="num">Open bids</th><th>Deadline</th></tr></thead>
        <tbody>
        <?php foreach ($projects as $p): ?>
            <tr><td><a href="project.php?id=<?= (int) $p['project_id'] ?>"><?= e($p['title']) ?></a></td>
                <td><?= badge($p['status']) ?></td><td><?= e($p['freelancer_name'] ?? '-') ?></td>
                <td><?= $p['progress_percent'] !== null ? progress_bar((int) $p['progress_percent']) : '-' ?></td>
                <td class="num"><?= (int) $p['open_bids'] ?></td><td><?= fmt_date($p['deadline']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$projects): ?><tr><td colspan="6" class="muted">No active projects. <a href="post_project.php">Post one now</a>.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
