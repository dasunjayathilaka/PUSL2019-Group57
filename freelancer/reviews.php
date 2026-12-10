<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('freelancer');
$fid = $me['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $aid    = input_int('assignment_id');
    $rating = input_int('rating');
    try {
        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException('Choose a rating from 1 to 5.');
        }
        $clientId = db_value('SELECT p.client_id FROM assignments a JOIN projects p ON p.project_id = a.project_id
                              WHERE a.assignment_id = ? AND a.freelancer_id = ?', [$aid, $fid]);
        if (!$clientId) {
            throw new RuntimeException('Assignment not found.');
        }
        db_exec("INSERT INTO reviews (assignment_id, reviewer_id, reviewee_id, reviewer_role, rating, comment)
                 VALUES (?, ?, ?, 'freelancer', ?, ?)",
            [$aid, $fid, $clientId, $rating, post('comment') ?: null]);
        flash('success', 'Thanks! Your review has been published.');
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('reviews.php');
}

// completed assignments this freelancer has not reviewed yet
$toReview = db_all("SELECT a.assignment_id, p.title, c.display_name AS client_name, a.completed_date
                    FROM assignments a
                    JOIN projects p ON p.project_id = a.project_id
                    JOIN clients c  ON c.client_id = p.client_id
                    WHERE a.freelancer_id = ? AND a.status = 'completed'
                      AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.assignment_id = a.assignment_id AND r.reviewer_role = 'freelancer')
                    ORDER BY a.completed_date DESC", [$fid]);

$received = db_all("SELECT r.*, p.title, c.display_name
                    FROM reviews r
                    JOIN assignments a ON a.assignment_id = r.assignment_id
                    JOIN projects p ON p.project_id = a.project_id
                    JOIN clients c ON c.client_id = r.reviewer_id
                    WHERE r.reviewee_id = ? ORDER BY r.created_at DESC", [$fid]);

$given = db_all("SELECT r.*, p.title, c.display_name
                 FROM reviews r
                 JOIN assignments a ON a.assignment_id = r.assignment_id
                 JOIN projects p ON p.project_id = a.project_id
                 JOIN clients c ON c.client_id = r.reviewee_id
                 WHERE r.reviewer_id = ? ORDER BY r.created_at DESC", [$fid]);

$myRating = db_value('SELECT fn_user_rating(?)', [$fid]);

$pageTitle = 'Reviews';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Reviews</h1><p>Your rating: <?= stars($myRating) ?> from <?= count($received) ?> reviews</p></div></div>

<?php foreach ($toReview as $t): ?>
<div class="card">
    <h2>Review <?= e($t['client_name']) ?> <small>for "<?= e($t['title']) ?>" (completed <?= fmt_date($t['completed_date']) ?>)</small></h2>
    <form method="post" class="form-row">
        <?= csrf_field() ?><input type="hidden" name="assignment_id" value="<?= (int) $t['assignment_id'] ?>">
        <div class="field"><label>Rating</label><select name="rating"><?= options([5 => '★★★★★ Excellent', 4 => '★★★★ Good', 3 => '★★★ Average', 2 => '★★ Poor', 1 => '★ Very poor'], 5) ?></select></div>
        <div class="field" style="grid-column: span 2"><label>Comment</label><input type="text" name="comment" maxlength="500" placeholder="Communication, clarity, payment..."></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary">Publish review</button></div>
    </form>
</div>
<?php endforeach; ?>

<div class="grid grid-2">
    <div class="card">
        <h2>Reviews I received</h2>
        <?php foreach ($received as $r): ?>
            <p><?= stars($r['rating']) ?> <strong><?= e($r['display_name']) ?></strong> <small><?= e($r['title']) ?> &middot; <?= fmt_date($r['created_at']) ?></small><br><?= e($r['comment']) ?></p>
        <?php endforeach; ?>
        <?php if (!$received): ?><p class="muted">No reviews yet.</p><?php endif; ?>
    </div>
    <div class="card">
        <h2>Reviews I gave clients</h2>
        <?php foreach ($given as $r): ?>
            <p><?= stars($r['rating']) ?> <strong><?= e($r['display_name']) ?></strong> <small><?= e($r['title']) ?> &middot; <?= fmt_date($r['created_at']) ?></small><br><?= e($r['comment']) ?></p>
        <?php endforeach; ?>
        <?php if (!$given): ?><p class="muted">No reviews given yet.</p><?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
