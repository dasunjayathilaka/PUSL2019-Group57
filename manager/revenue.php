<?php

require_once __DIR__ . '/../includes/auth.php';
require_role('manager', 'admin');

$from = $_GET['from'] ?? date('Y-01-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$error = null;
$rows = [];

try {
    $rows = db_call('sp_revenue_report', [$from, $to]);
} catch (PDOException $ex) {
    $error = db_error($ex);
}

// Totals per category for the chosen range
$byCategory = [];
foreach ($rows as $r) {
    $cat = $r['category_name'];
    $byCategory[$cat] = ($byCategory[$cat] ?? 0) + (float) $r['platform_revenue'];
}
arsort($byCategory);
$categoryChart = array_map(fn($k, $v) => ['category' => $k, 'revenue' => $v], array_keys($byCategory), $byCategory);

$monthly = db_all('SELECT * FROM vw_monthly_revenue WHERE revenue_month BETWEEN ? AND ? ORDER BY revenue_month',
    [substr($from, 0, 7), substr($to, 0, 7)]);

// Projects posted per month (demand trend)
$projectTrend = db_all("SELECT DATE_FORMAT(posted_at, '%Y-%m') AS month, COUNT(*) AS projects
                        FROM projects WHERE DATE(posted_at) BETWEEN ? AND ?
                        GROUP BY DATE_FORMAT(posted_at, '%Y-%m') ORDER BY month", [$from, $to]);

$totals = [
    'gross' => array_sum(array_column($rows, 'gross_volume')),
    'fees'  => array_sum(array_column($rows, 'platform_revenue')),
    'payouts' => array_sum(array_column($rows, 'freelancer_payouts')),
    'count' => array_sum(array_column($rows, 'payments')),
];

$pageTitle = 'Revenue trends';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><div><h1>Project &amp; revenue trends</h1><p>From <code>sp_revenue_report('<?= e($from) ?>', '<?= e($to) ?>')</code></p></div></div>

<div class="card">
    <form class="filters" method="get">
        <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
        <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
        <button class="btn btn-primary">Run report</button>
    </form>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
</div>

<div class="grid grid-4">
    <div class="card stat"><div class="label">Payments</div><div class="value"><?= (int) $totals['count'] ?></div></div>
    <div class="card stat"><div class="label">Gross volume</div><div class="value"><?= money($totals['gross']) ?></div></div>
    <div class="card stat"><div class="label">Platform revenue</div><div class="value"><?= money($totals['fees']) ?></div></div>
    <div class="card stat"><div class="label">Paid to freelancers</div><div class="value"><?= money($totals['payouts']) ?></div></div>
</div>

<div class="grid grid-2">
    <div class="card"><h2>Gross volume by month</h2><?= bar_chart($monthly, 'revenue_month', 'gross_volume', true) ?></div>
    <div class="card"><h2>Revenue by AI category</h2><?= bar_chart($categoryChart, 'category', 'revenue', true) ?></div>
    <div class="card"><h2>New projects per month</h2><?= bar_chart($projectTrend, 'month', 'projects') ?></div>
    <div class="card">
        <h2>Detail (month &times; category)</h2>
        <table>
            <thead><tr><th>Month</th><th>Category</th><th class="num">Payments</th><th class="num">Gross</th><th class="num">Revenue</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td><?= e($r['revenue_month']) ?></td><td><?= e($r['category_name']) ?></td><td class="num"><?= (int) $r['payments'] ?></td>
                    <td class="num"><?= money($r['gross_volume']) ?></td><td class="num"><?= money($r['platform_revenue']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="5" class="muted">No payments in this period.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
