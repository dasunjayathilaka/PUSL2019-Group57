<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('manager', 'admin');

$kpi = db_one("SELECT
        (SELECT COUNT(*) FROM projects)                                              AS projects,
        (SELECT COUNT(*) FROM projects WHERE status = 'completed')                   AS completed,
        (SELECT IFNULL(SUM(amount),0) FROM payments WHERE payment_status = 'completed')       AS gmv,
        (SELECT IFNULL(SUM(platform_fee),0) FROM payments WHERE payment_status = 'completed') AS revenue,
        (SELECT ROUND(AVG(agreed_amount),2) FROM assignments)                        AS avg_contract,
        (SELECT ROUND(AVG(rating),2) FROM reviews WHERE reviewer_role = 'client')    AS avg_rating,
        (SELECT ROUND(COUNT(*) / NULLIF((SELECT COUNT(*) FROM projects WHERE status <> 'cancelled'),0), 2) FROM proposals) AS bids_per_project,
        (SELECT ROUND(AVG(DATEDIFF(completed_date, start_date)),1) FROM assignments WHERE status = 'completed') AS avg_days");

$monthly = db_all('SELECT * FROM vw_monthly_revenue ORDER BY revenue_month');

$byCategory = db_all("SELECT c.category_name, COUNT(p.project_id) AS projects,
                             IFNULL(SUM(a.agreed_amount),0) AS contract_value
                      FROM ai_categories c
                      LEFT JOIN projects p ON p.category_id = c.category_id
                      LEFT JOIN assignments a ON a.project_id = p.project_id
                      GROUP BY c.category_id, c.category_name
                      ORDER BY contract_value DESC");

$topFreelancers = db_all('SELECT full_name, total_earnings, completed_assignments, avg_rating
                          FROM vw_freelancer_project_summary ORDER BY total_earnings DESC LIMIT 5');
$topClients = db_all('SELECT display_name, total_spent, total_projects FROM vw_client_project_summary ORDER BY total_spent DESC LIMIT 5');

$pageTitle = 'Platform overview';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div><h1>Platform overview</h1><p>Live figures from the reporting views.</p></div>
    <a class="btn btn-primary" href="reports.php">Open reports</a>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Gross volume (GMV)</div><div class="value"><?= money($kpi['gmv']) ?></div></div>
    <div class="card stat"><div class="label">Platform revenue</div><div class="value"><?= money($kpi['revenue']) ?></div>
        <div class="hint"><?= $kpi['gmv'] > 0 ? round($kpi['revenue'] / $kpi['gmv'] * 100, 1) : 0 ?>% take rate</div></div>
    <div class="card stat"><div class="label">Projects</div><div class="value"><?= (int) $kpi['projects'] ?></div>
        <div class="hint"><?= (int) $kpi['completed'] ?> completed</div></div>
    <div class="card stat"><div class="label">Avg contract</div><div class="value"><?= money($kpi['avg_contract']) ?></div></div>
    <div class="card stat"><div class="label">Avg freelancer rating</div><div class="value"><?= number_format((float) $kpi['avg_rating'], 2) ?> ★</div></div>
    <div class="card stat"><div class="label">Proposals per project</div><div class="value"><?= e($kpi['bids_per_project']) ?></div></div>
    <div class="card stat"><div class="label">Avg delivery time</div><div class="value"><?= e($kpi['avg_days']) ?> days</div></div>
    <div class="card stat"><div class="label">Completion rate</div><div class="value"><?= $kpi['projects'] ? round($kpi['completed'] / $kpi['projects'] * 100) : 0 ?>%</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Platform revenue by month</h2>
        <?= bar_chart($monthly, 'revenue_month', 'platform_revenue', true) ?>
        <p><a href="revenue.php">Revenue trends &rarr;</a></p>
    </div>
    <div class="card">
        <h2>Contract value by AI category</h2>
        <?= bar_chart(array_filter($byCategory, fn($r) => $r['contract_value'] > 0), 'category_name', 'contract_value', true) ?>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Top freelancers by earnings</h2>
        <table>
            <thead><tr><th>Freelancer</th><th class="num">Completed</th><th>Rating</th><th class="num">Earnings</th></tr></thead>
            <tbody><?php foreach ($topFreelancers as $f): ?>
                <tr><td><?= e($f['full_name']) ?></td><td class="num"><?= (int) $f['completed_assignments'] ?></td>
                    <td><?= stars($f['avg_rating']) ?></td><td class="num"><?= money($f['total_earnings']) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="card">
        <h2>Top clients by spend</h2>
        <table>
            <thead><tr><th>Client</th><th class="num">Projects</th><th class="num">Spent</th></tr></thead>
            <tbody><?php foreach ($topClients as $c): ?>
                <tr><td><?= e($c['display_name']) ?></td><td class="num"><?= (int) $c['total_projects'] ?></td><td class="num"><?= money($c['total_spent']) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
