<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];
$id  = input_int('id');

$project = db_one("SELECT p.*, c.display_name AS client_name, c.avg_rating AS client_rating, c.country AS client_country,
                          cat.category_name
                   FROM projects p
                   JOIN clients c ON c.client_id = p.client_id
                   JOIN ai_categories cat ON cat.category_id = p.category_id
                   WHERE p.project_id = ?", [$id]);
if (!$project) {
    flash('error', 'Project not found.');
    redirect('projects.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bid  = (float) post('bid_amount');
    $days = input_int('estimated_days');
    $letter = post('cover_letter');
    try {
        if ($bid <= 0 || $days < 1 || strlen($letter) < 30) {
            throw new RuntimeException('Enter a bid above 0, at least 1 day, and a cover letter of 30+ characters.');
        }
        db_exec('INSERT INTO proposals (project_id, freelancer_id, cover_letter, bid_amount, estimated_days) VALUES (?, ?, ?, ?, ?)',
            [$id, $fid, $letter, $bid, $days]);
        flash('success', 'Proposal submitted. You can track it under My Proposals.');
        redirect('proposals.php');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('project.php?id=' . $id);
}

$requirements = db_all('SELECT * FROM project_requirements WHERE project_id = ? ORDER BY requirement_no', [$id]);
$skills = db_all("SELECT s.skill_name, ps.min_proficiency, fs.proficiency_level AS my_level,
                         (fs.proficiency_level + 0) >= (ps.min_proficiency + 0) AS meets
                  FROM project_skills ps
                  JOIN ai_skills s ON s.skill_id = ps.skill_id
                  LEFT JOIN freelancer_skills fs ON fs.skill_id = ps.skill_id AND fs.freelancer_id = ?
                  WHERE ps.project_id = ?", [$fid, $id]);
$match = db_value('SELECT fn_skill_match_percent(?, ?)', [$fid, $id]);
$myProposal = db_one('SELECT * FROM proposals WHERE project_id = ? AND freelancer_id = ?', [$id, $fid]);
$proposalCount = (int) db_value('SELECT COUNT(*) FROM proposals WHERE project_id = ?', [$id]);

$pageTitle = $project['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1><?= e($project['title']) ?> <?= badge($project['status']) ?></h1>
        <p><?= e($project['category_name']) ?> &middot; <?= e($project['client_name']) ?>, <?= e($project['client_country']) ?> &middot; <?= stars($project['client_rating']) ?></p></div>
    <a class="btn btn-ghost" href="projects.php">&larr; All projects</a>
</div>

<div class="grid grid-2">
<div class="card">
    <h2>Project details</h2>
    <p><?= nl2br(e($project['description'])) ?></p>
    <dl class="details">
        <dt>Budget</dt><dd><?= money($project['budget_min']) ?> - <?= money($project['budget_max']) ?> (<?= e($project['budget_type']) ?>)</dd>
        <dt>Deadline</dt><dd><?= fmt_date($project['deadline']) ?></dd>
        <dt>Proposals so far</dt><dd><?= $proposalCount ?></dd>
        <dt>Your skill match</dt><dd><strong><?= (float) $match ?>%</strong></dd>
    </dl>
    <h3 style="margin-top:1rem">Requirements</h3>
    <ol style="padding-left:1.1rem">
        <?php foreach ($requirements as $r): ?><li><?= e($r['requirement_text']) ?> <small>(<?= e($r['priority']) ?>)</small></li><?php endforeach; ?>
    </ol>
    <h3>Required skills</h3>
    <table>
        <thead><tr><th>Skill</th><th>Minimum</th><th>Your level</th></tr></thead>
        <tbody>
        <?php foreach ($skills as $s): ?>
            <tr><td><?= e($s['skill_name']) ?></td><td><?= e(ucfirst($s['min_proficiency'])) ?></td>
                <td><?= $s['my_level'] ? e(ucfirst($s['my_level'])) . ' ' . ($s['meets'] ? '✔' : '✖') : '<span class="muted">not listed</span>' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <?php if ($myProposal): ?>
        <h2>Your proposal <?= badge($myProposal['status']) ?></h2>
        <dl class="details">
            <dt>Bid</dt><dd><?= money($myProposal['bid_amount']) ?></dd>
            <dt>Delivery</dt><dd><?= (int) $myProposal['estimated_days'] ?> days</dd>
            <dt>Submitted</dt><dd><?= fmt_date($myProposal['submitted_at'], 'd M Y H:i') ?></dd>
        </dl>
        <p><?= nl2br(e($myProposal['cover_letter'])) ?></p>
    <?php elseif ($project['status'] === 'open'): ?>
        <h2>Submit a proposal</h2>
        <form method="post">
            <?= csrf_field() ?>
            <div class="form-row">
                <div class="field"><label>Your bid (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" min="1" name="bid_amount" required data-fee-preview="#feePreview"
                           value="<?= e(round(($project['budget_min'] + $project['budget_max']) / 2)) ?>"></div>
                <div class="field"><label>Estimated days</label><input type="number" min="1" max="730" name="estimated_days" value="30" required></div>
            </div>
            <p class="muted" id="feePreview"></p>
            <div class="field"><label>Cover letter</label>
                <textarea name="cover_letter" rows="7" minlength="30" required placeholder="Explain your approach, similar work and why you are a good fit."></textarea></div>
            <button class="btn btn-primary">Send proposal</button>
        </form>
    <?php else: ?>
        <h2>Closed</h2><p class="muted">This project is no longer accepting proposals.</p>
    <?php endif; ?>
</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
