<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $paymentId = input_int('payment_id');
    $action    = post('action');
    $rules = [                       // action => [allowed current status, new status]
        'confirm' => ['pending',   'completed'],
        'fail'    => ['pending',   'failed'],
        'refund'  => ['completed', 'refunded'],
    ];
    try {
        if (!isset($rules[$action])) {
            throw new RuntimeException('Unknown action.');
        }
        [$from, $to] = $rules[$action];
        $n = db_exec('UPDATE payments SET payment_status = ? WHERE payment_id = ? AND payment_status = ?', [$to, $paymentId, $from]);
        flash($n ? 'success' : 'error', $n ? "Payment #{$paymentId} marked {$to}." : 'Payment is not in the right state for that action.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('payments.php?' . http_build_query(['status' => $_GET['status'] ?? '']));
}

$status = $_GET['status'] ?? '';
$sql = "SELECT pay.*, p.title, c.display_name AS client_name, f.full_name AS freelancer_name
        FROM payments pay
        JOIN assignments a ON a.assignment_id = pay.assignment_id
        JOIN projects p    ON p.project_id = a.project_id
        JOIN clients c     ON c.client_id = p.client_id
        JOIN freelancers f ON f.freelancer_id = a.freelancer_id";
$params = [];
if ($status !== '') { $sql .= ' WHERE pay.payment_status = ?'; $params[] = $status; }
$sql .= ' ORDER BY pay.paid_at DESC';
$payments = db_all($sql, $params);

$totals = db_one("SELECT IFNULL(SUM(CASE WHEN payment_status='completed' THEN amount END),0)       AS gross,
                         IFNULL(SUM(CASE WHEN payment_status='completed' THEN platform_fee END),0) AS fees,
                         IFNULL(SUM(CASE WHEN payment_status='pending' THEN amount END),0)         AS pending,
                         (SELECT IFNULL(SUM(outstanding_amount),0) FROM vw_project_payment_summary
                           WHERE assignment_status <> 'cancelled')                                AS outstanding
                  FROM payments");
$balances = db_all("SELECT * FROM vw_project_payment_summary WHERE outstanding_amount > 0 AND assignment_status <> 'cancelled' ORDER BY outstanding_amount DESC");

$pageTitle = 'Payments';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Payments</h1><p>Platform fees are calculated by <code>fn_platform_fee()</code> inside the database.</p></div></div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Gross volume</div><div class="value"><?= money($totals['gross']) ?></div></div>
    <div class="card stat"><div class="label">Platform fees earned</div><div class="value"><?= money($totals['fees']) ?></div></div>
    <div class="card stat"><div class="label">Pending</div><div class="value"><?= money($totals['pending']) ?></div></div>
    <div class="card stat"><div class="label">Outstanding from clients</div><div class="value"><?= money($totals['outstanding']) ?></div></div>
</div>

<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>Status</label><select name="status"><option value="">All</option>
            <?= options(['completed' => 'Completed', 'pending' => 'Pending', 'failed' => 'Failed', 'refunded' => 'Refunded'], $status) ?></select></div>
        <button class="btn btn-primary">Filter</button>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Reference</th><th>Project</th><th>Client &rarr; Freelancer</th><th class="num">Amount</th><th class="num">Fee</th><th class="num">To freelancer</th><th>Method</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td><?= (int) $p['payment_id'] ?></td>
                <td><small><?= e($p['transaction_ref']) ?></small></td>
                <td><?= e($p['title']) ?></td>
                <td><?= e($p['client_name']) ?> &rarr; <?= e($p['freelancer_name']) ?></td>
                <td class="num"><?= money($p['amount']) ?></td>
                <td class="num"><?= money($p['platform_fee']) ?></td>
                <td class="num"><?= money($p['freelancer_amount']) ?></td>
                <td><?= e(str_replace('_', ' ', $p['payment_method'])) ?></td>
                <td><?= badge($p['payment_status']) ?></td>
                <td><?= fmt_date($p['paid_at']) ?></td>
                <td><form method="post" class="inline actions"><?= csrf_field() ?>
                    <input type="hidden" name="payment_id" value="<?= (int) $p['payment_id'] ?>">
                    <?php if ($p['payment_status'] === 'pending'): ?>
                        <button class="btn btn-sm btn-success" name="action" value="confirm">Confirm</button>
                        <button class="btn btn-sm btn-ghost" name="action" value="fail">Fail</button>
                    <?php elseif ($p['payment_status'] === 'completed'): ?>
                        <button class="btn btn-sm btn-ghost" name="action" value="refund" data-confirm="Refund this payment?">Refund</button>
                    <?php endif; ?>
                </form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h2>Outstanding balances</h2>
    <table>
        <thead><tr><th>Project</th><th>Client</th><th>Freelancer</th><th class="num">Agreed</th><th class="num">Paid</th><th class="num">Outstanding</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($balances as $b): ?>
            <tr><td><?= e($b['title']) ?></td><td><?= e($b['client_name']) ?></td><td><?= e($b['freelancer_name']) ?></td>
                <td class="num"><?= money($b['agreed_amount']) ?></td><td class="num"><?= money($b['amount_paid']) ?></td>
                <td class="num"><strong><?= money($b['outstanding_amount']) ?></strong></td><td><?= badge($b['payment_status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
