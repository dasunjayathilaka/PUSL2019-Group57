<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];
$id  = input_int('id');

$project = db_one("SELECT p.*, cat.category_name FROM projects p
                   JOIN ai_categories cat ON cat.category_id = p.category_id
                   WHERE p.project_id = ? AND p.client_id = ?", [$id, $cid]);
if (!$project) {
    flash('error', 'Project not found.');
    redirect('projects.php');
}

/* ---------------- actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $proposalId = input_int('proposal_id');
    try {
        switch (post('action')) {
            case 'accept':
                db_call('sp_accept_proposal', [$proposalId, $cid]);
                flash('success', 'Freelancer selected. The project is now in progress and other proposals were declined.');
                break;
            case 'shortlist':
            case 'reject':
                $new = post('action') === 'shortlist' ? 'shortlisted' : 'rejected';
                db_exec("UPDATE proposals SET status = ? WHERE proposal_id = ? AND project_id = ? AND status IN ('pending','shortlisted')",
                    [$new, $proposalId, $id]);
                flash('success', 'Proposal ' . $new . '.');
                break;
            case 'complete':
                $aid = db_value('SELECT assignment_id FROM assignments WHERE project_id = ?', [$id]);
                db_call('sp_complete_assignment', [$aid]);
                flash('success', 'Work approved and project marked completed. Please leave a review.');
                break;
            case 'cancel':
                if ($project['status'] !== 'open') {
                    throw new RuntimeException('Only open projects can be cancelled. Raise a dispute for in-progress work.');
                }
                db_exec("UPDATE projects SET status = 'cancelled' WHERE project_id = ?", [$id]);
                db_exec("UPDATE proposals SET status = 'rejected' WHERE project_id = ? AND status IN ('pending','shortlisted')", [$id]);
                flash('success', 'Project cancelled.');
                break;
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('project.php?id=' . $id);
}

/* ---------------- data ---------------- */
$requirements = db_all('SELECT * FROM project_requirements WHERE project_id = ? ORDER BY requirement_no', [$id]);
$skills = db_all('SELECT s.skill_name, ps.min_proficiency FROM project_skills ps JOIN ai_skills s ON s.skill_id = ps.skill_id WHERE ps.project_id = ?', [$id]);
$proposals = db_all("SELECT pr.*, f.full_name, f.headline, f.avg_rating, f.country,
                            fn_skill_match_percent(pr.freelancer_id, pr.project_id) AS match_percent
                     FROM proposals pr JOIN freelancers f ON f.freelancer_id = pr.freelancer_id
                     WHERE pr.project_id = ?
                     ORDER BY FIELD(pr.status,'shortlisted','pending','accepted','rejected','withdrawn'), match_percent DESC", [$id]);
$assignment = db_one("SELECT a.*, f.full_name, fn_outstanding_amount(a.assignment_id) AS outstanding
                      FROM assignments a JOIN freelancers f ON f.freelancer_id = a.freelancer_id
                      WHERE a.project_id = ?", [$id]);
$history = db_all('SELECT * FROM project_status_history WHERE project_id = ? ORDER BY changed_at, history_id', [$id]);
$recommended = $project['status'] === 'open' ? array_slice(db_call('sp_find_freelancers_by_skills', [$id]), 0, 5) : [];

$pageTitle = $project['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1><?= e($project['title']) ?> <?= badge($project['status']) ?></h1>
        <p><?= e($project['category_name']) ?> &middot; <?= money($project['budget_min']) ?> - <?= money($project['budget_max']) ?> &middot; deadline <?= fmt_date($project['deadline']) ?></p></div>
    <div>
        <?php if ($project['status'] === 'open'): ?>
            <form method="post" class="inline"><?= csrf_field() ?>
                <button class="btn btn-ghost" name="action" value="cancel" data-confirm="Cancel this project? All proposals will be declined.">Cancel project</button></form>
        <?php endif; ?>
        <a class="btn btn-ghost" href="projects.php">&larr; My projects</a>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Brief</h2>
        <p><?= nl2br(e($project['description'])) ?></p>
        <h3>Requirements</h3>
        <ol style="padding-left:1.1rem">
            <?php foreach ($requirements as $r): ?><li><?= e($r['requirement_text']) ?> <small>(<?= e($r['priority']) ?>)</small></li><?php endforeach; ?>
        </ol>
        <h3>Required skills</h3>
        <?php foreach ($skills as $s): ?><span class="chip"><?= e($s['skill_name']) ?> &ge; <?= e($s['min_proficiency']) ?></span><?php endforeach; ?>
    </div>

    <div class="card">
    <?php if ($assignment): ?>
        <h2>Assigned freelancer</h2>
        <dl class="details">
            <dt>Freelancer</dt><dd><a href="<?= BASE_URL ?>/freelancer_profile.php?id=<?= (int) $assignment['freelancer_id'] ?>"><?= e($assignment['full_name']) ?></a></dd>
            <dt>Status</dt><dd><?= badge($assignment['status']) ?></dd>
            <dt>Progress</dt><dd><?= progress_bar((int) $assignment['progress_percent']) ?></dd>
            <dt>Due</dt><dd><?= fmt_date($assignment['due_date']) ?></dd>
            <dt>Agreed</dt><dd><?= money($assignment['agreed_amount']) ?></dd>
            <dt>Paid</dt><dd><?= money($assignment['amount_paid']) ?> <?= badge($assignment['payment_status']) ?></dd>
            <dt>Outstanding</dt><dd><?= money($assignment['outstanding']) ?></dd>
        </dl>
        <div style="margin-top:1rem">
            <?php if (in_array($assignment['status'], ['active', 'submitted'], true)): ?>
                <form method="post" class="inline"><?= csrf_field() ?>
                    <button class="btn btn-success" name="action" value="complete" data-confirm="Approve the work and mark the project completed?">Approve &amp; complete</button></form>
            <?php endif; ?>
            <?php if ($assignment['outstanding'] > 0 && $assignment['status'] !== 'cancelled'): ?>
                <a class="btn btn-primary" href="payments.php?assignment=<?= (int) $assignment['assignment_id'] ?>">Make a payment</a>
            <?php endif; ?>
            <?php if ($assignment['status'] === 'completed'): ?><a class="btn btn-ghost" href="reviews.php">Leave a review</a><?php endif; ?>
        </div>
    <?php else: ?>
        <h2>Recommended freelancers</h2>
        <p class="muted">Ranked by skill match using <code>sp_find_freelancers_by_skills</code>.</p>
        <table>
            <thead><tr><th>Freelancer</th><th class="num">Match</th><th>Rating</th><th class="num">Rate</th></tr></thead>
            <tbody>
            <?php foreach ($recommended as $r): ?>
                <tr><td><a href="<?= BASE_URL ?>/freelancer_profile.php?id=<?= (int) $r['freelancer_id'] ?>"><?= e($r['full_name']) ?></a><br><small><?= e($r['headline']) ?></small></td>
                    <td class="num"><strong><?= (float) $r['match_percent'] ?>%</strong></td><td><?= stars($r['avg_rating']) ?></td>
                    <td class="num"><?= money($r['hourly_rate']) ?>/hr</td></tr>
            <?php endforeach; ?>
            <?php if (!$recommended): ?><tr><td colspan="4" class="muted">No matching freelancers yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<div class="card">
    <h2>Proposals (<?= count($proposals) ?>)</h2>
    <?php foreach ($proposals as $p): ?>
        <div style="border-top:1px solid var(--line);padding:.9rem 0">
            <div class="page-head" style="margin:0">
                <div>
                    <h3 style="margin:0"><a href="<?= BASE_URL ?>/freelancer_profile.php?id=<?= (int) $p['freelancer_id'] ?>"><?= e($p['full_name']) ?></a> <?= badge($p['status']) ?></h3>
                    <small><?= e($p['headline']) ?> &middot; <?= e($p['country']) ?> &middot; <?= stars($p['avg_rating']) ?> &middot; skill match <?= (float) $p['match_percent'] ?>%</small>
                </div>
                <div style="text-align:right"><strong style="font-size:1.15rem"><?= money($p['bid_amount']) ?></strong><br><small><?= (int) $p['estimated_days'] ?> days</small></div>
            </div>
            <p style="margin:.4rem 0"><?= nl2br(e($p['cover_letter'])) ?></p>
            <?php if ($project['status'] === 'open' && in_array($p['status'], ['pending', 'shortlisted'], true)): ?>
                <form method="post" class="actions" style="display:flex;gap:.4rem"><?= csrf_field() ?>
                    <input type="hidden" name="proposal_id" value="<?= (int) $p['proposal_id'] ?>">
                    <button class="btn btn-success btn-sm" name="action" value="accept" data-confirm="Hire <?= e($p['full_name']) ?> for <?= money($p['bid_amount']) ?>?">Hire freelancer</button>
                    <?php if ($p['status'] === 'pending'): ?><button class="btn btn-ghost btn-sm" name="action" value="shortlist">Shortlist</button><?php endif; ?>
                    <button class="btn btn-ghost btn-sm" name="action" value="reject">Decline</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if (!$proposals): ?><p class="muted">No proposals yet.</p><?php endif; ?>
</div>

<div class="card">
    <h2>Project timeline</h2>
    <table>
        <thead><tr><th>When</th><th>From</th><th>To</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr><td><?= fmt_date($h['changed_at'], 'd M Y H:i') ?></td><td><?= $h['old_status'] ? badge($h['old_status']) : '-' ?></td><td><?= badge($h['new_status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
