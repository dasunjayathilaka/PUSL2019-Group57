<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aid    = input_int('assignment_id');
    $amount = round((float) post('amount'), 2);
    $method = post('payment_method');
    try {
        // the assignment must belong to one of this client's projects
        $owns = db_value('SELECT 1 FROM assignments a JOIN projects p ON p.project_id = a.project_id
                          WHERE a.assignment_id = ? AND p.client_id = ?', [$aid, $cid]);
        if (!$owns) {
            throw new RuntimeException('Assignment not found.');
        }
        if (!in_array($method, ['card', 'bank_transfer', 'paypal', 'wallet'], true)) {
            throw new RuntimeException('Choose a payment method.');
        }
        $result = db_call('sp_record_payment', [$aid, $amount, $method, post('note') ?: null]);
        flash('success', 'Payment of ' . money($amount) . ' recorded. Remaining balance: ' . money($result[0]['outstanding_amount']) . '.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('payments.php');
}

$balances = db_all("SELECT v.* FROM vw_project_payment_summary v
                    JOIN projects p ON p.project_id = v.project_id
                    WHERE p.client_id = ? AND v.assignment_status <> 'cancelled'
                    ORDER BY v.outstanding_amount DESC", [$cid]);
$payable = array_values(array_filter($balances, fn($b) => $b['outstanding_amount'] > 0));
$preselect = input_int('assignment');

$history = db_all("SELECT pay.*, p.title, f.full_name
                   FROM payments pay
                   JOIN assignments a ON a.assignment_id = pay.assignment_id
                   JOIN projects p    ON p.project_id = a.project_id
                   JOIN freelancers f ON f.freelancer_id = a.freelancer_id
                   WHERE p.client_id = ?
                   ORDER BY pay.paid_at DESC", [$cid]);

$pageTitle = 'Payments';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Payments</h1><p>Total spent: <?= money(db_value('SELECT fn_client_total_spent(?)', [$cid])) ?></p></div></div>

<div class="grid grid-2">
<div class="card">
    <h2>Make a payment</h2>
    <?php if ($payable): ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label>Project</label>
            <select name="assignment_id">
                <?php foreach ($payable as $b): ?>
                    <option value="<?= (int) $b['assignment_id'] ?>" <?= $preselect === (int) $b['assignment_id'] ? 'selected' : '' ?>>
                        <?= e($b['title']) ?> - <?= e($b['freelancer_name']) ?> (owed <?= money($b['outstanding_amount']) ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <div class="form-row">
            <div class="field"><label>Amount (<?= CURRENCY ?>)</label><input type="number" name="amount" step="0.01" min="1" required data-fee-preview="#feePreview"></div>
            <div class="field"><label>Method</label><select name="payment_method">
                <?= options(['card' => 'Credit / debit card', 'bank_transfer' => 'Bank transfer', 'paypal' => 'PayPal', 'wallet' => 'Platform wallet']) ?></select></div>
        </div>
        <p class="muted" id="feePreview"></p>
        <div class="field"><label>Note</label><input type="text" name="note" maxlength="255" placeholder="e.g. Milestone 2"></div>
        <button class="btn btn-primary" data-confirm="Confirm this payment?">Pay now</button>
        <p class="muted"><small>Demo only: no real card is charged.</small></p>
    </form>
    <?php else: ?>
        <p class="muted">Nothing to pay right now.</p>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Balances by project</h2>
    <table>
        <thead><tr><th>Project</th><th class="num">Agreed</th><th class="num">Paid</th><th class="num">Owed</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($balances as $b): ?>
            <tr><td><?= e($b['title']) ?><br><small><?= e($b['freelancer_name']) ?></small></td>
                <td class="num"><?= money($b['agreed_amount']) ?></td><td class="num"><?= money($b['amount_paid']) ?></td>
                <td class="num"><strong><?= money($b['outstanding_amount']) ?></strong></td><td><?= badge($b['payment_status']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$balances): ?><tr><td colspan="5" class="muted">No hired freelancers yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
</div>

<div class="card">
    <h2>Payment history</h2>
    <table>
        <thead><tr><th>Date</th><th>Reference</th><th>Project</th><th>Freelancer</th><th class="num">Amount</th><th>Method</th><th>Status</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr><td><?= fmt_date($h['paid_at']) ?></td><td><small><?= e($h['transaction_ref']) ?></small></td><td><?= e($h['title']) ?></td>
                <td><?= e($h['full_name']) ?></td><td class="num"><?= money($h['amount']) ?></td>
                <td><?= e(str_replace('_', ' ', $h['payment_method'])) ?></td><td><?= badge($h['payment_status']) ?></td><td><?= e($h['note']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$history): ?><tr><td colspan="8" class="muted">No payments yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
