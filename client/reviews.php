<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aid    = input_int('assignment_id');
    $rating = input_int('rating');
    try {
        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException('Choose a rating from 1 to 5.');
        }
        $freelancerId = db_value('SELECT a.freelancer_id FROM assignments a JOIN projects p ON p.project_id = a.project_id
                                  WHERE a.assignment_id = ? AND p.client_id = ?', [$aid, $cid]);
        if (!$freelancerId) {
            throw new RuntimeException('Assignment not found.');
        }
        db_exec("INSERT INTO reviews (assignment_id, reviewer_id, reviewee_id, reviewer_role, rating, comment)
                 VALUES (?, ?, ?, 'client', ?, ?)",
            [$aid, $cid, $freelancerId, $rating, post('comment') ?: null]);
        flash('success', 'Review published. The freelancer\'s rating has been updated.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('reviews.php');
}

$toReview = db_all("SELECT a.assignment_id, p.title, f.full_name, a.completed_date
                    FROM assignments a
                    JOIN projects p    ON p.project_id = a.project_id
                    JOIN freelancers f ON f.freelancer_id = a.freelancer_id
                    WHERE p.client_id = ? AND a.status = 'completed'
                      AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.assignment_id = a.assignment_id AND r.reviewer_role = 'client')
                    ORDER BY a.completed_date DESC", [$cid]);

$given = db_all("SELECT r.*, p.title, f.full_name, f.avg_rating AS current_avg
                 FROM reviews r
                 JOIN assignments a ON a.assignment_id = r.assignment_id
                 JOIN projects p ON p.project_id = a.project_id
                 JOIN freelancers f ON f.freelancer_id = r.reviewee_id
                 WHERE r.reviewer_id = ? ORDER BY r.created_at DESC", [$cid]);

$received = db_all("SELECT r.*, p.title, f.full_name
                    FROM reviews r
                    JOIN assignments a ON a.assignment_id = r.assignment_id
                    JOIN projects p ON p.project_id = a.project_id
                    JOIN freelancers f ON f.freelancer_id = r.reviewer_id
                    WHERE r.reviewee_id = ? ORDER BY r.created_at DESC", [$cid]);

$pageTitle = 'Reviews';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Reviews &amp; ratings</h1><p>Your rating from freelancers: <?= stars(db_value('SELECT fn_user_rating(?)', [$cid])) ?></p></div></div>

<?php foreach ($toReview as $t): ?>
<div class="card">
    <h2>Rate <?= e($t['full_name']) ?> <small>for "<?= e($t['title']) ?>" (completed <?= fmt_date($t['completed_date']) ?>)</small></h2>
    <form method="post" class="form-row">
        <?= csrf_field() ?><input type="hidden" name="assignment_id" value="<?= (int) $t['assignment_id'] ?>">
        <div class="field"><label>Rating</label><select name="rating"><?= options([5 => '★★★★★ Excellent', 4 => '★★★★ Good', 3 => '★★★ Average', 2 => '★★ Poor', 1 => '★ Very poor'], 5) ?></select></div>
        <div class="field" style="grid-column: span 2"><label>Comment</label><input type="text" name="comment" maxlength="500" placeholder="Quality, communication, deadlines..."></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary">Publish review</button></div>
    </form>
</div>
<?php endforeach; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Reviews I wrote</h2>
        <?php foreach ($given as $r): ?>
            <p><?= stars($r['rating']) ?> <strong><?= e($r['full_name']) ?></strong> <small><?= e($r['title']) ?> &middot; <?= fmt_date($r['created_at']) ?></small><br><?= e($r['comment']) ?></p>
        <?php endforeach; ?>
        <?php if (!$given): ?><p class="muted">No reviews yet.</p><?php endif; ?>
    </div>
    <div class="card">
        <h2>What freelancers say about me</h2>
        <?php foreach ($received as $r): ?>
            <p><?= stars($r['rating']) ?> <strong><?= e($r['full_name']) ?></strong> <small><?= e($r['title']) ?> &middot; <?= fmt_date($r['created_at']) ?></small><br><?= e($r['comment']) ?></p>
        <?php endforeach; ?>
        <?php if (!$received): ?><p class="muted">No reviews yet.</p><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
