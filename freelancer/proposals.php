<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $n = db_exec("UPDATE proposals SET status = 'withdrawn'
                  WHERE proposal_id = ? AND freelancer_id = ? AND status IN ('pending','shortlisted')",
        [input_int('proposal_id'), $fid]);
    flash($n ? 'success' : 'error', $n ? 'Proposal withdrawn.' : 'That proposal can no longer be withdrawn.');
    redirect('proposals.php');
}

$proposals = db_all("SELECT pr.*, p.title, p.status AS project_status, p.budget_min, p.budget_max,
                            c.display_name AS client_name
                     FROM proposals pr
                     JOIN projects p ON p.project_id = pr.project_id
                     JOIN clients c  ON c.client_id = p.client_id
                     WHERE pr.freelancer_id = ?
                     ORDER BY pr.submitted_at DESC", [$fid]);

$counts = array_count_values(array_column($proposals, 'status'));
$decided = ($counts['accepted'] ?? 0) + ($counts['rejected'] ?? 0);
$winRate = $decided ? round(($counts['accepted'] ?? 0) / $decided * 100) : 0;

$pageTitle = 'My proposals';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>My proposals</h1><p>Win rate <?= $winRate ?>% of decided proposals.</p></div></div>

<div class="grid grid-4">
    <?php foreach (['pending', 'shortlisted', 'accepted', 'rejected'] as $s): ?>
        <div class="card stat"><div class="label"><?= ucfirst($s) ?></div><div class="value"><?= (int) ($counts[$s] ?? 0) ?></div></div>
    <?php endforeach; ?>
</div>

<div class="card">
    <table>
        <thead><tr><th>Project</th><th>Client</th><th class="num">My bid</th><th class="num">Budget</th><th class="num">Days</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($proposals as $p): ?>
            <tr>
                <td><a href="project.php?id=<?= (int) $p['project_id'] ?>"><?= e($p['title']) ?></a><br><small>project <?= e(str_replace('_', ' ', $p['project_status'])) ?></small></td>
                <td><?= e($p['client_name']) ?></td>
                <td class="num"><?= money($p['bid_amount']) ?></td>
                <td class="num"><small><?= money($p['budget_min']) ?>-<?= money($p['budget_max']) ?></small></td>
                <td class="num"><?= (int) $p['estimated_days'] ?></td>
                <td><?= fmt_date($p['submitted_at']) ?></td>
                <td><?= badge($p['status']) ?></td>
                <td><?php if (in_array($p['status'], ['pending', 'shortlisted'], true)): ?>
                    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="proposal_id" value="<?= (int) $p['proposal_id'] ?>">
                    <button class="btn btn-sm btn-ghost" data-confirm="Withdraw this proposal?">Withdraw</button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$proposals): ?><tr><td colspan="8" class="muted">No proposals yet. <a href="projects.php">Find a project</a>.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
