<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

$payments = db_all("SELECT pay.*, p.title, c.display_name AS client_name
                    FROM payments pay
                    JOIN assignments a ON a.assignment_id = pay.assignment_id
                    JOIN projects p    ON p.project_id = a.project_id
                    JOIN clients c     ON c.client_id = p.client_id
                    WHERE a.freelancer_id = ?
                    ORDER BY pay.paid_at DESC", [$fid]);

$report = db_call('sp_freelancer_report', [$fid]);     // stored procedure

$totals = ['gross' => 0, 'fees' => 0, 'net' => 0, 'pending' => 0];
foreach ($payments as $p) {
    if ($p['payment_status'] === 'completed') {
        $totals['gross'] += $p['amount'];
        $totals['fees']  += $p['platform_fee'];
        $totals['net']   += $p['freelancer_amount'];
    } elseif ($p['payment_status'] === 'pending') {
        $totals['pending'] += $p['freelancer_amount'] ?: $p['amount'];
    }
}
$outstanding = array_sum(array_column($report, 'outstanding'));

$pageTitle = 'Earnings';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Earnings &amp; payments</h1><p>Platform fee: 10% up to $1,000, 8% up to $5,000, 5% above.</p></div></div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Net received</div><div class="value"><?= money($totals['net']) ?></div></div>
    <div class="card stat"><div class="label">Platform fees</div><div class="value"><?= money($totals['fees']) ?></div></div>
    <div class="card stat"><div class="label">Pending</div><div class="value"><?= money($totals['pending']) ?></div></div>
    <div class="card stat"><div class="label">Still owed by clients</div><div class="value"><?= money($outstanding) ?></div></div>
</div>

<div class="card">
    <h2>Per-project report</h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th>Project</th><th>Client</th><th>Status</th><th class="num">Agreed</th><th class="num">Paid</th><th class="num">Outstanding</th><th class="num">Net to me</th><th>Client rating</th></tr></thead>
        <tbody>
        <?php foreach ($report as $r): ?>
            <tr><td><?= e($r['title']) ?><br><small><?= fmt_date($r['start_date']) ?> &rarr; <?= fmt_date($r['completed_date'] ?: $r['due_date']) ?></small></td>
                <td><?= e($r['client_name']) ?></td><td><?= badge($r['assignment_status']) ?></td>
                <td class="num"><?= money($r['agreed_amount']) ?></td><td class="num"><?= money($r['amount_paid']) ?></td>
                <td class="num"><?= money($r['outstanding']) ?></td><td class="num"><?= money($r['net_received']) ?></td>
                <td><?= $r['client_rating'] ? stars($r['client_rating']) : '<span class="muted">-</span>' ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$report): ?><tr><td colspan="8" class="muted">No projects yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h2>Payment history</h2>
    <table>
        <thead><tr><th>Date</th><th>Reference</th><th>Project</th><th class="num">Gross</th><th class="num">Fee</th><th class="num">Net</th><th>Method</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr><td><?= fmt_date($p['paid_at']) ?></td><td><small><?= e($p['transaction_ref']) ?></small></td>
                <td><?= e($p['title']) ?><br><small><?= e($p['client_name']) ?></small></td>
                <td class="num"><?= money($p['amount']) ?></td><td class="num"><?= money($p['platform_fee']) ?></td>
                <td class="num"><?= money($p['freelancer_amount']) ?></td><td><?= e(str_replace('_', ' ', $p['payment_method'])) ?></td>
                <td><?= badge($p['payment_status']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$payments): ?><tr><td colspan="8" class="muted">No payments yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
