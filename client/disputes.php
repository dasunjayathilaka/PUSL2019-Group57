<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $projectId = input_int('project_id');
    try {
        $owns = db_value("SELECT 1 FROM projects WHERE project_id = ? AND client_id = ? AND status IN ('in_progress','completed','disputed')",
            [$projectId, $cid]);
        if (!$owns) {
            throw new RuntimeException('You can only raise disputes on your own assigned projects.');
        }
        if (post('subject') === '' || strlen(post('description')) < 20) {
            throw new RuntimeException('Give a subject and a description of at least 20 characters.');
        }
        db_exec('INSERT INTO disputes (project_id, raised_by, subject, description) VALUES (?, ?, ?, ?)',
            [$projectId, $cid, post('subject'), post('description')]);
        flash('success', 'Dispute submitted. Our support team will review it.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('disputes.php');
}

$eligible = db_all("SELECT project_id AS id, title AS name FROM projects
                    WHERE client_id = ? AND status IN ('in_progress','completed','disputed') ORDER BY posted_at DESC", [$cid]);

$disputes = db_all("SELECT d.*, p.title, u.email AS raised_email, s.full_name AS handler
                    FROM disputes d
                    JOIN projects p ON p.project_id = d.project_id
                    JOIN users u ON u.user_id = d.raised_by
                    LEFT JOIN staff s ON s.staff_id = d.handled_by
                    WHERE p.client_id = ?
                    ORDER BY d.created_at DESC", [$cid]);

$pageTitle = 'Disputes';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Disputes</h1><p>Complaints about your projects, raised by you or your freelancers.</p></div></div>

<div class="grid grid-2">
<div class="card">
    <h2>Raise a dispute</h2>
    <?php if ($eligible): ?>
    <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label>Project</label><select name="project_id"><?= options($eligible) ?></select></div>
        <div class="field"><label>Subject</label><input type="text" name="subject" maxlength="150" required></div>
        <div class="field"><label>Description</label><textarea name="description" required></textarea></div>
        <button class="btn btn-danger">Submit dispute</button>
    </form>
    <?php else: ?><p class="muted">Disputes can be raised once a freelancer is working on a project.</p><?php endif; ?>
</div>
<div class="card">
    <h2>History</h2>
    <table>
        <thead><tr><th>Subject</th><th>Project</th><th>Status</th><th>Handler</th></tr></thead>
        <tbody>
        <?php foreach ($disputes as $d): ?>
            <tr><td><?= e($d['subject']) ?><br><small>by <?= e($d['raised_email']) ?>, <?= fmt_date($d['created_at']) ?></small>
                    <?php if ($d['resolution']): ?><br><small><strong>Outcome:</strong> <?= e($d['resolution']) ?></small><?php endif; ?></td>
                <td><?= e($d['title']) ?></td><td><?= badge($d['status']) ?></td><td><?= e($d['handler'] ?? '-') ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$disputes): ?><tr><td colspan="4" class="muted">No disputes.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
