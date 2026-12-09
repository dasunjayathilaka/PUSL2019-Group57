<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aid = input_int('assignment_id');
    // make sure the assignment belongs to this freelancer
    $asg = db_one('SELECT a.*, p.status AS project_status FROM assignments a JOIN projects p ON p.project_id = a.project_id
                   WHERE a.assignment_id = ? AND a.freelancer_id = ?', [$aid, $fid]);
    try {
        if (!$asg) {
            throw new RuntimeException('Assignment not found.');
        }
        switch (post('action')) {
            case 'progress':
                $pct = max(0, min(99, input_int('progress_percent')));
                db_exec("UPDATE assignments SET progress_percent = ? WHERE assignment_id = ? AND status = 'active'", [$pct, $aid]);
                flash('success', 'Progress updated to ' . $pct . '%.');
                break;
            case 'submit':
                db_exec("UPDATE assignments SET status = 'submitted', progress_percent = 100 WHERE assignment_id = ? AND status = 'active'", [$aid]);
                flash('success', 'Work submitted. The client will review and mark it complete.');
                break;
            case 'dispute':
                if (post('subject') === '' || strlen(post('description')) < 20) {
                    throw new RuntimeException('Give the dispute a subject and a description of 20+ characters.');
                }
                db_exec('INSERT INTO disputes (project_id, raised_by, subject, description) VALUES (?, ?, ?, ?)',
                    [$asg['project_id'], $fid, post('subject'), post('description')]);
                flash('success', 'Dispute raised. An administrator will contact you.');
                break;
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('assignments.php');
}

$assignments = db_all("SELECT a.*, p.title, p.status AS project_status, c.display_name AS client_name,
                              fn_outstanding_amount(a.assignment_id) AS outstanding,
                              (SELECT COUNT(*) FROM disputes d WHERE d.project_id = a.project_id AND d.status IN ('open','investigating')) AS open_disputes
                       FROM assignments a
                       JOIN projects p ON p.project_id = a.project_id
                       JOIN clients c  ON c.client_id = p.client_id
                       WHERE a.freelancer_id = ?
                       ORDER BY FIELD(a.status,'active','submitted','completed','cancelled'), a.due_date", [$fid]);

$pageTitle = 'My work';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>My work</h1><p>Projects you have been selected for.</p></div></div>

<?php foreach ($assignments as $a):
    $overdue = in_array($a['status'], ['active', 'submitted'], true) && $a['due_date'] < date('Y-m-d'); ?>
<div class="card">
    <div class="page-head" style="margin-bottom:.5rem">
        <div><h2 style="margin:0"><?= e($a['title']) ?> <?= badge($a['status']) ?> <?= $a['project_status'] === 'disputed' ? badge('disputed') : '' ?></h2>
             <p><?= e($a['client_name']) ?> &middot; started <?= fmt_date($a['start_date']) ?> &middot; due <?= fmt_date($a['due_date']) ?>
                <?= $overdue ? '<span class="badge badge-red">overdue</span>' : '' ?></p></div>
        <div style="min-width:180px"><?= progress_bar((int) $a['progress_percent']) ?></div>
    </div>
    <dl class="details">
        <dt>Agreed amount</dt><dd><?= money($a['agreed_amount']) ?></dd>
        <dt>Paid so far</dt><dd><?= money($a['amount_paid']) ?> <?= badge($a['payment_status']) ?></dd>
        <dt>Outstanding</dt><dd><?= money($a['outstanding']) ?></dd>
        <?php if ($a['completed_date']): ?><dt>Completed</dt><dd><?= fmt_date($a['completed_date']) ?></dd><?php endif; ?>
    </dl>

    <?php if ($a['status'] === 'active'): ?>
        <form method="post" class="filters" style="margin-top:1rem">
            <?= csrf_field() ?><input type="hidden" name="assignment_id" value="<?= (int) $a['assignment_id'] ?>">
            <div class="field"><label>Progress %</label><input type="number" name="progress_percent" min="0" max="99" value="<?= (int) $a['progress_percent'] ?>"></div>
            <button class="btn btn-ghost" name="action" value="progress">Update progress</button>
            <button class="btn btn-success" name="action" value="submit" data-confirm="Submit the final work to the client?">Submit final work</button>
        </form>
    <?php elseif ($a['status'] === 'completed'): ?>
        <p><a href="reviews.php">Review this client &rarr;</a></p>
    <?php endif; ?>

    <?php if (in_array($a['status'], ['active', 'submitted'], true) && !$a['open_disputes']): ?>
        <details style="margin-top:.75rem"><summary class="muted">Raise a dispute</summary>
            <form method="post" style="margin-top:.5rem">
                <?= csrf_field() ?><input type="hidden" name="assignment_id" value="<?= (int) $a['assignment_id'] ?>">
                <input type="hidden" name="action" value="dispute">
                <div class="field"><label>Subject</label><input type="text" name="subject" maxlength="150" required></div>
                <div class="field"><label>What happened?</label><textarea name="description" required></textarea></div>
                <button class="btn btn-danger btn-sm">Raise dispute</button>
            </form>
        </details>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$assignments): ?><div class="card muted">No assignments yet. Submit proposals to win work.</div><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
