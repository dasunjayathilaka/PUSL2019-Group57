<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('manager', 'admin');

$types = [
    'projects'    => 'Projects',
    'freelancers' => 'Freelancers',
    'clients'     => 'Clients',
    'services'    => 'AI services',
    'payments'    => 'Payments',
];
$type = isset($types[$_GET['type'] ?? '']) ? $_GET['type'] : 'projects';
$freelancerId = input_int('freelancer');

/* Each report: [SQL, column labels]. Columns are the SELECT aliases. */
switch ($type) {
    case 'freelancers':
        if ($freelancerId) {
            $title = 'Freelancer report: ' . db_value('SELECT full_name FROM freelancers WHERE freelancer_id = ?', [$freelancerId]);
            $rows  = db_call('sp_freelancer_report', [$freelancerId]);
        } else {
            $title = 'Freelancer performance';
            $rows  = db_all('SELECT freelancer_id, full_name, country, account_status, hourly_rate, avg_rating, total_proposals,
                                    total_assignments, active_assignments, completed_assignments, total_contract_value, total_earnings
                             FROM vw_freelancer_project_summary ORDER BY total_earnings DESC');
        }
        break;
    case 'clients':
        $title = 'Client activity';
        $rows  = db_all('SELECT client_id, display_name, client_type, country, industry, avg_rating, total_projects,
                                open_projects, in_progress_projects, completed_projects, total_spent
                         FROM vw_client_project_summary ORDER BY total_spent DESC');
        break;
    case 'services':
        $title = 'AI service report';
        $rows  = db_all('SELECT category_name, service_name, base_price, freelancers_offering, avg_service_rate,
                                min_service_rate, max_service_rate, category_projects
                         FROM vw_ai_service_report ORDER BY category_name, service_name');
        break;
    case 'payments':
        $title = 'Project payment summary';
        $rows  = db_all('SELECT project_id, title, client_name, freelancer_name, agreed_amount, amount_paid,
                                outstanding_amount, payment_status, platform_fees, payment_count, last_payment_at
                         FROM vw_project_payment_summary ORDER BY project_id');
        break;
    default:
        $title = 'Project status report';
        $rows  = db_all("SELECT p.project_id, p.title, cat.category_name, c.display_name AS client, p.status,
                                p.budget_min, p.budget_max, p.posted_at, p.deadline,
                                (SELECT COUNT(*) FROM proposals pr WHERE pr.project_id = p.project_id) AS proposals,
                                f.full_name AS freelancer, a.agreed_amount, a.progress_percent
                         FROM projects p
                         JOIN ai_categories cat ON cat.category_id = p.category_id
                         JOIN clients c ON c.client_id = p.client_id
                         LEFT JOIN assignments a ON a.project_id = p.project_id
                         LEFT JOIN freelancers f ON f.freelancer_id = a.freelancer_id
                         ORDER BY p.posted_at DESC");
}

/* ---------------- CSV export ---------------- */
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    if ($rows) {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
    }
    fclose($out);
    exit;
}

$moneyCols = ['hourly_rate', 'total_contract_value', 'total_earnings', 'total_spent', 'base_price', 'avg_service_rate',
              'min_service_rate', 'max_service_rate', 'agreed_amount', 'amount_paid', 'outstanding_amount', 'platform_fees',
              'budget_min', 'budget_max', 'outstanding', 'net_received'];
$statusCols = ['status', 'account_status', 'payment_status', 'assignment_status'];

$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Reports</h1><p><?= e($title) ?> &middot; <?= count($rows) ?> rows</p></div>
    <a class="btn btn-primary" href="?<?= http_build_query(['type' => $type, 'freelancer' => $freelancerId ?: null, 'export' => 1]) ?>">Download CSV</a>
</div>

<div class="tabs">
    <?php foreach ($types as $k => $label): ?>
        <a class="<?= $type === $k ? 'active' : '' ?>" href="?type=<?= $k ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<div class="card">
    <?php if ($freelancerId): ?><p><a href="?type=freelancers">&larr; All freelancers</a></p><?php endif; ?>
    <input type="text" placeholder="Filter rows..." data-table-filter="#reportTable" style="max-width:280px;margin-bottom:1rem">
    <div class="table-wrap">
    <table id="reportTable">
        <thead><tr>
            <?php foreach (array_keys($rows[0] ?? []) as $col): ?>
                <th class="<?= in_array($col, $moneyCols, true) ? 'num' : '' ?>"><?= e(str_replace('_', ' ', $col)) ?></th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
            <?php foreach ($row as $col => $val): ?>
                <?php if (in_array($col, $moneyCols, true)): ?>
                    <td class="num"><?= $val === null ? '-' : money($val) ?></td>
                <?php elseif (in_array($col, $statusCols, true)): ?>
                    <td><?= badge($val) ?></td>
                <?php elseif ($col === 'full_name' && $type === 'freelancers' && !$freelancerId): ?>
                    <td><a href="?type=freelancers&freelancer=<?= (int) $row['freelancer_id'] ?>"><?= e($val) ?></a></td>
                <?php else: ?>
                    <td><?= e($val ?? '-') ?></td>
                <?php endif; ?>
            <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td class="muted">No data.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
