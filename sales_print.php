<?php
// MT-API — Mikhmon-style Selling Report print page.
// Plain, print-friendly, no sidebar/buttons — like Mikhmon report/print.php.
// Opened in a new tab from Reports > Sale Report. Ctrl+P > Save as PDF.
// Data: the USED vouchers from the router itself, exactly like Mikhmon:
// /system/script/print ?comment=mikhmon (script name = date-|-time-|-username-|-price-|-...-|-profile-|-comment),
// plus vouchers generated through MT-API. Default: last month.
require 'vendor/autoload.php';
require 'auth.php';
require 'mikrotik_store.php';
use RouterOS\Client;
use RouterOS\Query;
$token = $_GET['token'] ?? '';
$username = getUsernameFromToken($token);
if ($username === null) { http_response_code(401); die('Please login first.'); }
$identity = (string)($_GET['identity'] ?? '');
$router = findRouterForUser($username, $identity);
if (!$router) die('Select a router first.');
// Same canonical router key as api.php — only this router's logged sales.
$routerKey = strtolower($router['owner'] ?? $username) . ':' . (string)$router['identity'];
// Default: 1st of the current month to today (same as the report page).
$lastFirst = date('Y-m-01');
$lastEnd = date('Y-m-d');
$start = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['start'] ?? '')) ? $_GET['start'] : $lastFirst;
$end = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['end'] ?? '')) ? $_GET['end'] : $lastEnd;
$profFilter = preg_match('/^[A-Za-z0-9._\-]{1,64}$/', (string)($_GET['profile'] ?? '')) ? $_GET['profile'] : '';
$mon = ['jan' => '01', 'feb' => '02', 'mar' => '03', 'apr' => '04', 'may' => '05', 'jun' => '06', 'jul' => '07', 'aug' => '08', 'sep' => '09', 'oct' => '10', 'nov' => '11', 'dec' => '12'];
$parseDate = function ($s) use ($mon) {
    $s = trim((string)$s);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) return $m[1] . '-' . $m[2] . '-' . $m[3];
    if (preg_match('/^(\d{4})\/(\d{2})\/(\d{2})/', $s, $m)) return $m[1] . '-' . $m[2] . '-' . $m[3];
    if (preg_match('/^([a-z]{3})\/(\d{1,2})\/(\d{4})/i', $s, $m) && isset($mon[strtolower($m[1])])) return $m[3] . '-' . $mon[strtolower($m[1])] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT);
    if (preg_match('/^(\d{1,2})-([a-z]{3})-(\d{4})/i', $s, $m) && isset($mon[strtolower($m[2])])) return $m[3] . '-' . $mon[strtolower($m[2])] . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
    $t = strtotime($s);
    return $t ? date('Y-m-d', $t) : null;
};
$rows = [];
try {
    $client = new Client(['host' => $router['host'], 'user' => $router['user'], 'pass' => $router['pass'], 'port' => intval($router['port'])]);
    $q = new Query('/system/script/print');
    foreach ($client->query($q)->read() as $s) {
        $p = explode('-|-', (string)($s['name'] ?? ''));
        $d = null; $row = null;
        if (count($p) >= 4) { $d = $parseDate($p[0]); if ($d !== null) $row = ['date' => $d, 'time' => $p[1] ?? '', 'username' => $p[2] ?? '', 'profile' => $p[7] ?? '', 'comment' => $p[8] ?? '', 'validity' => $p[6] ?? '', 'price' => floatval($p[3] ?? 0)]; }
        if ($row === null) { $d = $parseDate((string)($s['source'] ?? '')) ?: $parseDate((string)($s['owner'] ?? '')); if ($d !== null && count($p) >= 3) $row = ['date' => $d, 'time' => $p[1] ?? '', 'username' => $p[2] ?? '', 'profile' => $p[7] ?? '', 'comment' => $p[8] ?? '', 'validity' => $p[6] ?? '', 'price' => floatval($p[3] ?? 0)]; }
        if ($row === null || $row['date'] < $start || $row['date'] > $end) continue;
        if ($profFilter !== '' && ($row['profile'] ?? '') !== $profFilter) continue;
        $rows[] = $row;
    }
} catch (Exception $e) { die('Cannot connect to router.'); }
$seen = []; foreach ($rows as $r) $seen[$r['username'] . '|' . $r['date'] . '|' . $r['time']] = 1;
$f = __DIR__ . '/data/sales_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $username) . '.json';
if (is_file($f)) foreach ((json_decode(file_get_contents($f), true) ?: []) as $r) { if ((string)($r['router'] ?? '') !== $routerKey) continue; $d = substr((string)($r['date'] ?? ''), 0, 10); if ($d >= $start && $d <= $end) { $k = ($r['username'] ?? '') . '|' . $d . '|' . ($r['time'] ?? ''); if (!isset($seen[$k])) $rows[] = $r; } }
usort($rows, fn($a, $b) => strcmp(($a['date'] ?? '') . ($a['time'] ?? ''), ($b['date'] ?? '') . ($b['time'] ?? '')));
// Selling price rule: 1 day = 1 AED — a sale with price 0 is priced from
// its validity ("30d") or profile name ("30Days"): 30Days = 30 AED.
$saleDays = function ($r) {
    $v = trim((string)($r['validity'] ?? ''));
    if ($v !== '' && preg_match('/^(\d+(?:\.\d+)?)\s*([dhwmy]?)/i', $v, $m)) {
        $n = floatval($m[1]); $u = strtolower($m[2]);
        return $u === 'h' ? $n / 24 : ($u === 'w' ? $n * 7 : ($u === 'm' ? $n * 30 : ($u === 'y' ? $n * 365 : $n)));
    }
    if (preg_match('/(\d+)\s*days?/i', (string)($r['profile'] ?? ''), $m)) return floatval($m[1]);
    return 0;
};
foreach ($rows as &$r) { $p = floatval($r['price'] ?? 0); $r['price'] = $p > 0 ? $p : $saleDays($r) * 1.0; }
unset($r);
$total = 0; foreach ($rows as $r) $total += floatval($r['price'] ?? 0);
$esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
// Report date format: 01/DEC/2026 (DD/MON/YYYY, month in capitals).
$fmtDate = fn($d) => strtoupper(date('d/M/Y', strtotime((string)$d)));
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>.:: MT-API <?= $esc($router['name']) ?> ::.</title>
<style>body{font-family:Arial,Helvetica,sans-serif;color:#26343d;margin:24px}h1{font-size:22px;margin:0}h2{font-size:16px;color:#64748b;margin:4px 0 16px}.head{display:flex;justify-content:space-between;border-bottom:2px solid #26343d;padding-bottom:8px;margin-bottom:12px}table{width:100%;border-collapse:collapse;font-size:13px}th,td{text-align:left;padding:7px 6px;border-bottom:1px solid #e2e8f0}th{text-transform:uppercase;font-size:11px;color:#64748b}.total{font-weight:800;font-size:15px;margin-top:12px}@media print{body{margin:0}}</style>
</head><body>
<h1>Selling Report</h1><h2><?= $esc($router['name']) ?></h2>
<div class="head"><span>Selling Report <?= $esc(strtoupper(date('M Y', strtotime($start)))) ?> — <?= $esc($fmtDate($start)) ?> to <?= $esc($fmtDate($end)) ?></span><span>Total&nbsp;&nbsp;AED <?= number_format($total, 2) ?></span></div>
<table><thead><tr><th>№</th><th>Date</th><th>Time</th><th>Username</th><th>Profile</th><th>Comment</th><th>Price</th></tr></thead><tbody>
<?php $i = 1; foreach ($rows as $r): ?>
<tr><td><?= $i++ ?></td><td><?= $esc($fmtDate($r['date'] ?? '')) ?></td><td><?= $esc($r['time'] ?? '') ?></td><td><?= $esc($r['username'] ?? '') ?></td><td><?= $esc($r['profile'] ?? '') ?></td><td><?= $esc($r['comment'] ?? '') ?></td><td><?= $esc($r['price'] ?? 0) ?></td></tr>
<?php endforeach; if (empty($rows)): ?><tr><td colspan="7">No data available</td></tr><?php endif; ?>
</tbody></table>
<p class="total">Total: AED <?= number_format($total, 2) ?> — <?= count($rows) ?> sale(s)</p>
<p style="color:#64748b;font-size:12px">MT-API v1.0 © 2026 Future Networks Academy</p>
</body></html>
