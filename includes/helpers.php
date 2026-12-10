<?php

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function money($amount): string
{
    return CURRENCY . number_format((float) $amount, 2);
}

function fmt_date($date, string $format = 'd M Y'): string
{
    return $date ? date($format, strtotime($date)) : '-';
}

/** Trimmed POST value. */
function post(string $key, $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

/** Integer GET/POST value. */
function input_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : $default;
}

/* ---------------- Flash messages ---------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flash(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/** Coloured status pill used in tables. */
function badge(?string $status): string
{
    $map = [
        'open' => 'blue', 'in_progress' => 'amber', 'completed' => 'green', 'cancelled' => 'grey',
        'disputed' => 'red', 'pending' => 'amber', 'shortlisted' => 'blue', 'accepted' => 'green',
        'rejected' => 'red', 'withdrawn' => 'grey', 'active' => 'green', 'submitted' => 'blue',
        'suspended' => 'red', 'unpaid' => 'red', 'partial' => 'amber', 'paid' => 'green',
        'failed' => 'red', 'refunded' => 'grey', 'investigating' => 'amber', 'resolved' => 'green',
        'available' => 'green', 'busy' => 'amber', 'unavailable' => 'grey',
    ];
    $colour = $map[$status] ?? 'grey';
    return '<span class="badge badge-' . $colour . '">' . e(str_replace('_', ' ', (string) $status)) . '</span>';
}

/** Star rating display, e.g. ★★★★☆ 4.20 */
function stars($rating): string
{
    $r = (float) $rating;
    if ($r <= 0) {
        return '<span class="muted">No ratings</span>';
    }
    $full = (int) round($r);
    return '<span class="stars">' . str_repeat('★', $full) . str_repeat('☆', 5 - $full) . '</span> ' . number_format($r, 2);
}

/** Builds <option> tags. $selected may be a value or array of values. */
function options(array $items, $selected = null, string $valueKey = 'id', string $labelKey = 'name'): string
{
    $html = '';
    $selected = (array) $selected;
    foreach ($items as $key => $item) {
        $value = is_array($item) ? $item[$valueKey] : $key;
        $label = is_array($item) ? $item[$labelKey] : $item;
        $sel   = in_array((string) $value, array_map('strval', $selected), true) ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}

/** Horizontal bar chart in pure HTML/CSS (works offline, no JS library). */
function bar_chart(array $rows, string $labelKey, string $valueKey, bool $isMoney = false): string
{
    if (!$rows) {
        return '<p class="muted">No data yet.</p>';
    }
    $max = max(array_map(fn($r) => (float) $r[$valueKey], $rows)) ?: 1;
    $html = '<div class="bar-chart">';
    foreach ($rows as $r) {
        $pct   = round((float) $r[$valueKey] / $max * 100, 1);
        $value = $isMoney ? money($r[$valueKey]) : number_format((float) $r[$valueKey]);
        $html .= '<div class="bar-row"><span class="bar-label">' . e($r[$labelKey]) . '</span>'
               . '<span class="bar-track"><span class="bar-fill" style="width:' . $pct . '%"></span></span>'
               . '<span class="bar-value">' . $value . '</span></div>';
    }
    return $html . '</div>';
}

/** Progress bar for assignment tracking. */
function progress_bar(int $percent): string
{
    $percent = max(0, min(100, $percent));
    return '<div class="progress"><div class="progress-fill" style="width:' . $percent . '%"></div></div>'
         . '<small>' . $percent . '%</small>';
}
