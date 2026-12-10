<?php

require_once __DIR__ . '/../includes/auth.php';
$me  = require_role('client');
$cid = $me['user_id'];

$errors = [];
$old = $_POST;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $skillIds = array_filter(array_map('intval', (array) ($_POST['skills'] ?? [])));
    $requirements = array_filter(array_map('trim', explode("\n", (string) ($_POST['requirements'] ?? ''))));
    $min = (float) post('budget_min');
    $max = (float) post('budget_max');

    if (strlen(post('title')) < 8)        { $errors[] = 'Title must be at least 8 characters.'; }
    if (strlen(post('description')) < 30) { $errors[] = 'Describe the project in at least 30 characters.'; }
    if ($min <= 0 || $max < $min)         { $errors[] = 'Budget must be above 0 and maximum must not be less than minimum.'; }
    if (!$skillIds)                       { $errors[] = 'Select at least one required skill.'; }
    if (post('deadline') <= date('Y-m-d')) { $errors[] = 'Deadline must be in the future.'; }

    if (!$errors) {
        try {
            $row = db_call('sp_register_project', [
                $cid, input_int('category_id'), post('title'), post('description'),
                post('budget_type') === 'hourly' ? 'hourly' : 'fixed', $min, $max, post('deadline'),
                implode(',', $skillIds),
                implode('|', array_map(fn($r) => str_replace('|', '/', $r), $requirements)),
            ]);
            flash('success', 'Project posted! Freelancers can now send proposals.');
            redirect('project.php?id=' . (int) $row[0]['project_id']);
        } catch (PDOException $ex) {
            $errors[] = db_error($ex);
        }
    }
}

$categories = db_all('SELECT category_id AS id, category_name AS name FROM ai_categories WHERE is_active = 1 ORDER BY category_name');
$skills = db_all("SELECT s.skill_id, s.skill_name, c.category_name
                  FROM ai_skills s JOIN ai_categories c ON c.category_id = s.category_id
                  WHERE c.is_active = 1 ORDER BY c.category_name, s.skill_name");
$selectedSkills = array_map('intval', (array) ($old['skills'] ?? []));

$pageTitle = 'Post a project';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Post an AI project</h1><p>Clear requirements attract better proposals.</p></div></div>

<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<div class="card">
<form method="post">
    <?= csrf_field() ?>
    <div class="form-row">
        <div class="field" style="grid-column: span 2"><label>Project title</label>
            <input type="text" name="title" maxlength="150" value="<?= e($old['title'] ?? '') ?>" placeholder="e.g. Invoice data extraction with OCR + NLP" required></div>
        <div class="field"><label>AI category</label><select name="category_id"><?= options($categories, $old['category_id'] ?? null) ?></select></div>
    </div>
    <div class="field"><label>Description</label>
        <textarea name="description" rows="5" required placeholder="Goal, data available, expected deliverables"><?= e($old['description'] ?? '') ?></textarea></div>
    <div class="form-row">
        <div class="field"><label>Budget type</label><select name="budget_type"><?= options(['fixed' => 'Fixed price', 'hourly' => 'Hourly (estimated total)'], $old['budget_type'] ?? 'fixed') ?></select></div>
        <div class="field"><label>Budget minimum</label><input type="number" step="0.01" min="1" name="budget_min" value="<?= e($old['budget_min'] ?? '') ?>" required></div>
        <div class="field"><label>Budget maximum</label><input type="number" step="0.01" min="1" name="budget_max" value="<?= e($old['budget_max'] ?? '') ?>" required></div>
        <div class="field"><label>Deadline</label><input type="date" name="deadline" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($old['deadline'] ?? date('Y-m-d', strtotime('+45 days'))) ?>" required></div>
    </div>
    <div class="field"><label>Requirements (one per line)</label>
        <textarea name="requirements" rows="4" placeholder="Model must run on CPU&#10;Provide API documentation"><?= e($old['requirements'] ?? '') ?></textarea></div>
    <div class="field">
        <label>Required skills</label>
        <div class="checkbox-list">
            <?php foreach ($skills as $s): ?>
                <label><input type="checkbox" name="skills[]" value="<?= (int) $s['skill_id'] ?>" <?= in_array((int) $s['skill_id'], $selectedSkills, true) ? 'checked' : '' ?>>
                    <?= e($s['skill_name']) ?> <small><?= e($s['category_name']) ?></small></label>
            <?php endforeach; ?>
        </div>
    </div>
    <button class="btn btn-primary">Post project</button>
</form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
