<?php

require_once __DIR__ . '/../includes/auth.php';
$me = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $disputeId = input_int('dispute_id');
    $action    = post('action');
    try {
        if ($action === 'investigate') {
            db_exec("UPDATE disputes SET status = 'investigating', handled_by = ? WHERE dispute_id = ? AND status = 'open'",
                [$me['user_id'], $disputeId]);
            flash('success', "Dispute #{$disputeId} assigned to you.");
        } elseif (in_array($action, ['resolved', 'rejected'], true)) {
            $resolution = post('resolution');
            if ($resolution === '') {
                throw new RuntimeException('Write a resolution note before closing the dispute.');
            }
            db_exec("UPDATE disputes SET status = ?, resolution = ?, handled_by = IFNULL(handled_by, ?)
                     WHERE dispute_id = ? AND status IN ('open','investigating')",
                [$action, $resolution, $me['user_id'], $disputeId]);
            flash('success', "Dispute #{$disputeId} {$action}.");
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('disputes.php');
}

$disputes = db_all("SELECT d.*, p.title, p.status AS project_status, u.email AS raised_email, u.role AS raised_role,
                           s.full_name AS handler
                    FROM disputes d
                    JOIN projects p ON p.project_id = d.project_id
                    JOIN users u    ON u.user_id = d.raised_by
                    LEFT JOIN staff s ON s.staff_id = d.handled_by
                    ORDER BY FIELD(d.status,'open','investigating','resolved','rejected'), d.created_at DESC");

$pageTitle = 'Disputes';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Complaints &amp; disputes</h1><p>Open disputes freeze the project until they are closed.</p></div></div>

<?php foreach ($disputes as $d): $isOpen = in_array($d['status'], ['open', 'investigating'], true); ?>
<div class="card">
    <div class="page-head" style="margin-bottom:.5rem">
        <div>
            <h2 style="margin:0">#<?= (int) $d['dispute_id'] ?> <?= e($d['subject']) ?> <?= badge($d['status']) ?></h2>
            <p>Project <a href="projects.php?id=<?= (int) $d['project_id'] ?>"><?= e($d['title']) ?></a> <?= badge($d['project_status']) ?>
               &middot; raised by <?= e($d['raised_email']) ?> (<?= e($d['raised_role']) ?>) on <?= fmt_date($d['created_at'], 'd M Y H:i') ?></p>
        </div>
        <div class="muted">Handler: <?= e($d['handler'] ?? 'unassigned') ?></div>
    </div>
    <p><?= nl2br(e($d['description'])) ?></p>
    <?php if (!$isOpen): ?>
        <p><strong>Resolution:</strong> <?= e($d['resolution']) ?> <small>(closed <?= fmt_date($d['resolved_at'], 'd M Y H:i') ?>)</small></p>
    <?php else: ?>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="dispute_id" value="<?= (int) $d['dispute_id'] ?>">
            <div class="field"><label>Resolution note</label><textarea name="resolution" placeholder="What was decided and why"></textarea></div>
            <?php if ($d['status'] === 'open'): ?><button class="btn btn-ghost" name="action" value="investigate">Start investigating</button><?php endif; ?>
            <button class="btn btn-success" name="action" value="resolved">Resolve</button>
            <button class="btn btn-danger" name="action" value="rejected">Reject complaint</button>
        </form>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
