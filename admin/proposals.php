<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $n = db_exec("UPDATE proposals SET status = 'rejected'
                      WHERE proposal_id = ? AND status IN ('pending','shortlisted')", [input_int('proposal_id')]);
        flash($n ? 'success' : 'error', $n ? 'Proposal rejected.' : 'Only pending or shortlisted proposals can be rejected.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    }
    redirect('proposals.php?' . http_build_query(['status' => $_GET['status'] ?? '']));
}

$status = $_GET['status'] ?? '';
$sql = "SELECT pr.proposal_id, pr.bid_amount, pr.estimated_days, pr.status, pr.submitted_at, pr.cover_letter,
               p.project_id, p.title, p.budget_min, p.budget_max, f.full_name, f.avg_rating
        FROM proposals pr
        JOIN projects p    ON p.project_id = pr.project_id
        JOIN freelancers f ON f.freelancer_id = pr.freelancer_id";
$params = [];
if ($status !== '') { $sql .= ' WHERE pr.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY pr.submitted_at DESC';
$proposals = db_all($sql, $params);

$summary = db_all('SELECT status, COUNT(*) AS total, ROUND(AVG(bid_amount),2) AS avg_bid FROM proposals GROUP BY status ORDER BY total DESC');

$pageTitle = 'Proposals';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Proposals</h1><p>Every bid submitted on the platform.</p></div></div>

<div class="grid grid-4">
    <?php foreach ($summary as $s): ?>
        <div class="card stat"><div class="label"><?= e(ucfirst($s['status'])) ?></div><div class="value"><?= (int) $s['total'] ?></div>
            <div class="hint">avg bid <?= money($s['avg_bid']) ?></div></div>
    <?php endforeach; ?>
</div>

<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>Status</label><select name="status"><option value="">All</option>
            <?= options(['pending' => 'Pending', 'shortlisted' => 'Shortlisted', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn'], $status) ?></select></div>
        <button class="btn btn-primary">Filter</button>
        <input type="text" placeholder="Quick search..." data-table-filter="#propTable" style="max-width:240px">
    </form>
    <div class="table-wrap">
    <table id="propTable">
        <thead><tr><th>#</th><th>Project</th><th>Freelancer</th><th class="num">Bid</th><th class="num">Budget</th><th class="num">Days</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($proposals as $p): ?>
            <tr>
                <td><?= (int) $p['proposal_id'] ?></td>
                <td><a href="projects.php?id=<?= (int) $p['project_id'] ?>"><?= e($p['title']) ?></a><br><small title="<?= e($p['cover_letter']) ?>"><?= e(mb_strimwidth($p['cover_letter'], 0, 60, '...')) ?></small></td>
                <td><?= e($p['full_name']) ?><br><small><?= stars($p['avg_rating']) ?></small></td>
                <td class="num"><?= money($p['bid_amount']) ?></td>
                <td class="num"><small><?= money($p['budget_min']) ?>-<?= money($p['budget_max']) ?></small></td>
                <td class="num"><?= (int) $p['estimated_days'] ?></td>
                <td><?= badge($p['status']) ?></td>
                <td><?= fmt_date($p['submitted_at']) ?></td>
                <td><?php if (in_array($p['status'], ['pending', 'shortlisted'], true)): ?>
                    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="proposal_id" value="<?= (int) $p['proposal_id'] ?>">
                    <button class="btn btn-sm btn-ghost" data-confirm="Reject this proposal?">Reject</button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
