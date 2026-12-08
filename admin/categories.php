<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$tab = in_array($_GET['tab'] ?? '', ['categories', 'skills', 'services'], true) ? $_GET['tab'] : 'categories';

/* ---------------- actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');
    try {
        switch ($action) {
            case 'add_category':
                db_exec('INSERT INTO ai_categories (category_name, description) VALUES (?, ?)',
                    [post('category_name'), post('description') ?: null]);
                flash('success', 'Category added.');
                break;
            case 'toggle_category':
                db_exec('UPDATE ai_categories SET is_active = NOT is_active WHERE category_id = ?', [input_int('id')]);
                flash('success', 'Category visibility updated.');
                break;
            case 'add_skill':
                db_exec('INSERT INTO ai_skills (category_id, skill_name, description) VALUES (?, ?, ?)',
                    [input_int('category_id'), post('skill_name'), post('description') ?: null]);
                flash('success', 'Skill added.');
                break;
            case 'delete_skill':
                db_exec('DELETE FROM ai_skills WHERE skill_id = ?', [input_int('id')]);
                flash('success', 'Skill removed.');
                break;
            case 'add_service':
                db_exec('INSERT INTO ai_services (category_id, service_name, description, base_price) VALUES (?, ?, ?, ?)',
                    [input_int('category_id'), post('service_name'), post('description') ?: null, (float) post('base_price')]);
                flash('success', 'Service added.');
                break;
            case 'update_price':
                db_exec('UPDATE ai_services SET base_price = ? WHERE service_id = ?', [(float) post('base_price'), input_int('id')]);
                flash('success', 'Base price updated.');
                break;
            case 'delete_service':
                db_exec('DELETE FROM ai_services WHERE service_id = ?', [input_int('id')]);
                flash('success', 'Service removed.');
                break;
        }
    } catch (PDOException $ex) {
        flash('error', db_error($ex));
    }
    redirect('categories.php?tab=' . $tab);
}

$categories = db_all("SELECT c.*,
                        (SELECT COUNT(*) FROM ai_skills s WHERE s.category_id = c.category_id)   AS skills,
                        (SELECT COUNT(*) FROM ai_services s WHERE s.category_id = c.category_id) AS services,
                        (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.category_id)    AS projects
                      FROM ai_categories c ORDER BY c.category_name");
$categoryOptions = array_column($categories, 'category_name', 'category_id');

$pageTitle = 'Skills & services';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>AI skills &amp; service categories</h1><p>The catalogue freelancers and clients choose from.</p></div></div>

<div class="tabs">
    <a class="<?= $tab === 'categories' ? 'active' : '' ?>" href="?tab=categories">Categories</a>
    <a class="<?= $tab === 'skills' ? 'active' : '' ?>" href="?tab=skills">Skills</a>
    <a class="<?= $tab === 'services' ? 'active' : '' ?>" href="?tab=services">Services</a>
</div>

<?php if ($tab === 'categories'): ?>
<div class="card">
    <table>
        <thead><tr><th>Category</th><th>Description</th><th class="num">Skills</th><th class="num">Services</th><th class="num">Projects</th><th>Visible</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr><td><strong><?= e($c['category_name']) ?></strong></td><td><?= e($c['description']) ?></td>
                <td class="num"><?= (int) $c['skills'] ?></td><td class="num"><?= (int) $c['services'] ?></td><td class="num"><?= (int) $c['projects'] ?></td>
                <td><?= $c['is_active'] ? badge('active') : badge('cancelled') ?></td>
                <td><form method="post" class="inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_category"><input type="hidden" name="id" value="<?= (int) $c['category_id'] ?>">
                    <button class="btn btn-sm btn-ghost"><?= $c['is_active'] ? 'Hide' : 'Show' ?></button></form></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="card">
    <h2>Add category</h2>
    <form method="post" class="form-row"><?= csrf_field() ?>
        <input type="hidden" name="action" value="add_category">
        <div class="field"><label>Name</label><input type="text" name="category_name" required maxlength="60"></div>
        <div class="field"><label>Description</label><input type="text" name="description" maxlength="255"></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary">Add category</button></div>
    </form>
</div>

<?php elseif ($tab === 'skills'):
    $skills = db_all("SELECT s.*, c.category_name,
                        (SELECT COUNT(*) FROM freelancer_skills fs WHERE fs.skill_id = s.skill_id) AS freelancers,
                        (SELECT COUNT(*) FROM project_skills ps WHERE ps.skill_id = s.skill_id)   AS projects
                      FROM ai_skills s JOIN ai_categories c ON c.category_id = s.category_id
                      ORDER BY c.category_name, s.skill_name"); ?>
<div class="card">
    <input type="text" placeholder="Search skills..." data-table-filter="#skillsTable" style="max-width:300px;margin-bottom:1rem">
    <table id="skillsTable">
        <thead><tr><th>Skill</th><th>Category</th><th>Description</th><th class="num">Freelancers</th><th class="num">Projects</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($skills as $s): ?>
            <tr><td><strong><?= e($s['skill_name']) ?></strong></td><td><?= e($s['category_name']) ?></td><td><?= e($s['description']) ?></td>
                <td class="num"><?= (int) $s['freelancers'] ?></td><td class="num"><?= (int) $s['projects'] ?></td>
                <td><form method="post" class="inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_skill"><input type="hidden" name="id" value="<?= (int) $s['skill_id'] ?>">
                    <button class="btn btn-sm btn-ghost" data-confirm="Delete this skill?">Delete</button></form></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="card">
    <h2>Add skill</h2>
    <form method="post" class="form-row"><?= csrf_field() ?>
        <input type="hidden" name="action" value="add_skill">
        <div class="field"><label>Skill name</label><input type="text" name="skill_name" required maxlength="80"></div>
        <div class="field"><label>Category</label><select name="category_id"><?= options($categoryOptions) ?></select></div>
        <div class="field"><label>Description</label><input type="text" name="description" maxlength="255"></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary">Add skill</button></div>
    </form>
</div>

<?php else:
    $services = db_all('SELECT * FROM vw_ai_service_report ORDER BY category_name, service_name'); ?>
<div class="card">
    <table>
        <thead><tr><th>Service</th><th>Category</th><th class="num">Freelancers</th><th class="num">Avg rate</th><th>Base price</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
            <tr><td><strong><?= e($s['service_name']) ?></strong></td><td><?= e($s['category_name']) ?></td>
                <td class="num"><?= (int) $s['freelancers_offering'] ?></td>
                <td class="num"><?= $s['avg_service_rate'] ? money($s['avg_service_rate']) : '-' ?></td>
                <td><form method="post" class="inline" style="display:flex;gap:.35rem"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_price"><input type="hidden" name="id" value="<?= (int) $s['service_id'] ?>">
                    <input type="number" step="0.01" min="1" name="base_price" value="<?= e($s['base_price']) ?>" style="width:110px">
                    <button class="btn btn-sm btn-ghost">Save</button></form></td>
                <td><form method="post" class="inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_service"><input type="hidden" name="id" value="<?= (int) $s['service_id'] ?>">
                    <button class="btn btn-sm btn-ghost" data-confirm="Delete this service?">Delete</button></form></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="card">
    <h2>Add service</h2>
    <form method="post" class="form-row"><?= csrf_field() ?>
        <input type="hidden" name="action" value="add_service">
        <div class="field"><label>Service name</label><input type="text" name="service_name" required maxlength="100"></div>
        <div class="field"><label>Category</label><select name="category_id"><?= options($categoryOptions) ?></select></div>
        <div class="field"><label>Base price</label><input type="number" step="0.01" min="1" name="base_price" required></div>
        <div class="field"><label>Description</label><input type="text" name="description" maxlength="255"></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn-primary">Add service</button></div>
    </form>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
