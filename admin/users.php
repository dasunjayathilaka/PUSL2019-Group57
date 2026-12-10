<?php

require_once __DIR__ . '/../includes/auth.php';
$me = require_role('admin');

/* ---------------- actions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');
    $userId = input_int('user_id');

    try {
        if (in_array($action, ['suspend', 'activate'], true)) {
            if ($userId === $me['user_id']) {
                throw new RuntimeException('You cannot change your own account status.');
            }
            $newStatus = $action === 'suspend' ? 'suspended' : 'active';
            db_exec('UPDATE users SET account_status = ? WHERE user_id = ?', [$newStatus, $userId]);
            flash('success', "Account #{$userId} is now {$newStatus}.");
        }

        if ($action === 'create_staff') {
            $email = post('email');
            $role  = post('role') === 'manager' ? 'manager' : 'admin';
            $pass  = $_POST['password'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8 || post('full_name') === '' || post('job_title') === '') {
                throw new RuntimeException('Enter a valid email, name, job title and a password of 8+ characters.');
            }
            $pdo = db();
            $pdo->beginTransaction();
            db_exec('INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)',
                [$email, password_hash($pass, PASSWORD_DEFAULT), $role]);
            $newId = (int) $pdo->lastInsertId();
            db_exec('INSERT INTO staff (staff_id, full_name, job_title, department, phone, hired_date) VALUES (?, ?, ?, ?, ?, CURDATE())',
                [$newId, post('full_name'), post('job_title'), post('department'), post('phone') ?: null]);
            $pdo->commit();
            flash('success', "Staff account created for {$email}.");
        }
    } catch (PDOException $ex) {
        if (db()->inTransaction()) { db()->rollBack(); }
        flash('error', db_error($ex));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('users.php' . ($userId ? '?id=' . $userId : ''));
}

/* ---------------- single account view ---------------- */
$detail = null;
if (isset($_GET['id'])) {
    $detail = db_one('SELECT * FROM users WHERE user_id = ?', [input_int('id')]);
    if ($detail) {
        switch ($detail['role']) {
            case 'freelancer':
                $profile = db_one('SELECT * FROM vw_freelancer_project_summary WHERE freelancer_id = ?', [$detail['user_id']]);
                $extra   = db_one('SELECT headline, phone, city, experience_years, availability FROM freelancers WHERE freelancer_id = ?', [$detail['user_id']]);
                break;
            case 'client':
                $profile = db_one('SELECT * FROM vw_client_project_summary WHERE client_id = ?', [$detail['user_id']]);
                $extra   = db_one('SELECT contact_person, phone, city, website FROM clients WHERE client_id = ?', [$detail['user_id']]);
                break;
            default:
                $profile = db_one('SELECT full_name, job_title, department, phone, hired_date FROM staff WHERE staff_id = ?', [$detail['user_id']]);
                $extra   = [];
        }
    }
}

/* ---------------- list with filters ---------------- */
$role   = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';
$q      = trim($_GET['q'] ?? '');

$sql = "SELECT u.user_id, u.email, u.role, u.account_status, u.created_at, u.last_login,
               COALESCE(f.full_name, c.display_name, s.full_name) AS name,
               COALESCE(f.country, c.country, '-') AS country
        FROM users u
        LEFT JOIN freelancers f ON f.freelancer_id = u.user_id
        LEFT JOIN clients c     ON c.client_id     = u.user_id
        LEFT JOIN staff s       ON s.staff_id      = u.user_id
        WHERE 1 = 1";
$params = [];
if (in_array($role, ['admin', 'manager', 'freelancer', 'client'], true)) {
    $sql .= ' AND u.role = ?';
    $params[] = $role;
}
if (in_array($status, ['active', 'suspended', 'pending'], true)) {
    $sql .= ' AND u.account_status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $sql .= ' AND (u.email LIKE ? OR f.full_name LIKE ? OR c.display_name LIKE ? OR s.full_name LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%");
}
$sql .= ' ORDER BY u.role, u.user_id';
$users = db_all($sql, $params);

$pageTitle = 'Accounts';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Accounts</h1><p>Manage freelancer, client and staff accounts.</p></div>
</div>

<?php if ($detail): ?>
<div class="card">
    <h2>Account #<?= (int) $detail['user_id'] ?> &middot; <?= e($detail['email']) ?> <?= badge($detail['account_status']) ?></h2>
    <div class="grid grid-2">
        <dl class="details">
            <dt>Role</dt><dd><?= e(ucfirst($detail['role'])) ?></dd>
            <dt>Joined</dt><dd><?= fmt_date($detail['created_at']) ?></dd>
            <dt>Last login</dt><dd><?= fmt_date($detail['last_login'], 'd M Y H:i') ?></dd>
            <?php foreach (($extra ?? []) as $k => $v): ?>
                <dt><?= e(ucwords(str_replace('_', ' ', $k))) ?></dt><dd><?= e($v ?? '-') ?></dd>
            <?php endforeach; ?>
        </dl>
        <dl class="details">
            <?php foreach (($profile ?? []) as $k => $v): ?>
                <dt><?= e(ucwords(str_replace('_', ' ', $k))) ?></dt><dd><?= e($v ?? '-') ?></dd>
            <?php endforeach; ?>
        </dl>
    </div>
    <?php if ($detail['user_id'] != $me['user_id']): ?>
        <form method="post" style="margin-top:1rem">
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" value="<?= (int) $detail['user_id'] ?>">
            <?php if ($detail['account_status'] === 'active'): ?>
                <button class="btn btn-danger" name="action" value="suspend" data-confirm="Suspend this account?">Suspend account</button>
            <?php else: ?>
                <button class="btn btn-success" name="action" value="activate">Activate account</button>
            <?php endif; ?>
            <a class="btn btn-ghost" href="users.php">Back to list</a>
        </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>Search</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Name or email"></div>
        <div class="field"><label>Role</label>
            <select name="role"><option value="">All roles</option>
                <?= options(['freelancer' => 'Freelancer', 'client' => 'Client', 'admin' => 'Admin', 'manager' => 'Manager'], $role) ?>
            </select></div>
        <div class="field"><label>Status</label>
            <select name="status"><option value="">Any status</option>
                <?= options(['active' => 'Active', 'suspended' => 'Suspended', 'pending' => 'Pending'], $status) ?>
            </select></div>
        <button class="btn btn-primary">Filter</button>
        <a class="btn btn-ghost" href="users.php">Reset</a>
    </form>

    <div class="table-wrap">
    <table>
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Country</th><th>Status</th><th>Last login</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int) $u['user_id'] ?></td>
                <td><?= e($u['name']) ?></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e(ucfirst($u['role'])) ?></td>
                <td><?= e($u['country']) ?></td>
                <td><?= badge($u['account_status']) ?></td>
                <td><?= fmt_date($u['last_login']) ?></td>
                <td><a class="btn btn-sm btn-ghost" href="users.php?id=<?= (int) $u['user_id'] ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?><tr><td colspan="8" class="muted">No accounts match.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h2>Create staff account</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create_staff">
        <div class="form-row">
            <div class="field"><label>Full name</label><input type="text" name="full_name" required></div>
            <div class="field"><label>Email</label><input type="email" name="email" required></div>
            <div class="field"><label>Temporary password</label><input type="password" name="password" minlength="8" required></div>
        </div>
        <div class="form-row">
            <div class="field"><label>Role</label><select name="role"><?= options(['admin' => 'Administrative staff', 'manager' => 'Manager / decision maker']) ?></select></div>
            <div class="field"><label>Job title</label><input type="text" name="job_title" required></div>
            <div class="field"><label>Department</label>
                <select name="department"><?= options(array_combine($d = ['Operations', 'Finance', 'Support', 'Management', 'Compliance'], $d)) ?></select></div>
            <div class="field"><label>Phone</label><input type="text" name="phone"></div>
        </div>
        <button class="btn btn-primary">Create account</button>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
