<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$counts = db_one("
    SELECT (SELECT COUNT(*) FROM freelancers)                                   AS freelancers,
           (SELECT COUNT(*) FROM clients)                                       AS clients,
           (SELECT COUNT(*) FROM users WHERE account_status = 'suspended')     AS suspended,
           (SELECT COUNT(*) FROM projects WHERE status IN ('open','in_progress','disputed')) AS live_projects,
           (SELECT COUNT(*) FROM proposals WHERE status = 'pending')           AS pending_proposals,
           (SELECT COUNT(*) FROM disputes WHERE status IN ('open','investigating')) AS open_disputes,
           (SELECT COUNT(*) FROM payments WHERE payment_status = 'pending')    AS pending_payments,
           (SELECT IFNULL(SUM(platform_fee),0) FROM payments WHERE payment_status = 'completed') AS platform_revenue");

$projectStatus = db_all("SELECT REPLACE(status,'_',' ') AS status, COUNT(*) AS total
                         FROM projects GROUP BY status ORDER BY total DESC");

$recentUsers = db_all("SELECT user_id, email, role, account_status, created_at
                       FROM users ORDER BY created_at DESC LIMIT 6");

$openDisputes = db_all("SELECT d.dispute_id, d.subject, d.status, d.created_at, p.title
                        FROM disputes d JOIN projects p ON p.project_id = d.project_id
                        WHERE d.status IN ('open','investigating')
                        ORDER BY d.created_at");

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Admin dashboard</h1><p>Accounts, catalogue, projects, payments and disputes.</p></div>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Freelancers</div><div class="value"><?= (int) $counts['freelancers'] ?></div></div>
    <div class="card stat"><div class="label">Clients</div><div class="value"><?= (int) $counts['clients'] ?></div></div>
    <div class="card stat"><div class="label">Live projects</div><div class="value"><?= (int) $counts['live_projects'] ?></div></div>
    <div class="card stat"><div class="label">Platform revenue</div><div class="value"><?= money($counts['platform_revenue']) ?></div></div>
    <div class="card stat"><div class="label">Pending proposals</div><div class="value"><?= (int) $counts['pending_proposals'] ?></div></div>
    <div class="card stat"><div class="label">Open disputes</div><div class="value"><?= (int) $counts['open_disputes'] ?></div><a class="hint" href="disputes.php">Handle disputes</a></div>
    <div class="card stat"><div class="label">Pending payments</div><div class="value"><?= (int) $counts['pending_payments'] ?></div><a class="hint" href="payments.php?status=pending">Review payments</a></div>
    <div class="card stat"><div class="label">Suspended accounts</div><div class="value"><?= (int) $counts['suspended'] ?></div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Projects by status</h2>
        <?= bar_chart($projectStatus, 'status', 'total') ?>
    </div>
    <div class="card">
        <h2>Disputes needing attention</h2>
        <table>
            <thead><tr><th>#</th><th>Subject</th><th>Project</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($openDisputes as $d): ?>
                <tr><td><?= (int) $d['dispute_id'] ?></td><td><?= e($d['subject']) ?></td>
                    <td><?= e($d['title']) ?></td><td><?= badge($d['status']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$openDisputes): ?><tr><td colspan="4" class="muted">No open disputes.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Newest accounts</h2>
    <table>
        <thead><tr><th>ID</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
        <tbody>
        <?php foreach ($recentUsers as $u): ?>
            <tr><td><?= (int) $u['user_id'] ?></td>
                <td><a href="users.php?id=<?= (int) $u['user_id'] ?>"><?= e($u['email']) ?></a></td>
                <td><?= e(ucfirst($u['role'])) ?></td><td><?= badge($u['account_status']) ?></td>
                <td><?= fmt_date($u['created_at']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
