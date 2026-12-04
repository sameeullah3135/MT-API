<?php
// MT-API — Mikhmon-style voucher print page (Cards System > Print / QR / Small,
// and Users list bulk Print for the ticked rows).
// Plain cards-only page, like Mikhmon voucher/print.php. Opens in a new tab;
// Ctrl+P > Save as PDF. The page title IS the file name, so the saved PDF is
// named after the voucher comment (e.g. vc-325-12.02.26-TEST.pdf) — for ticked
// users it is their shared comment, otherwise Vouchers-<date>.
// Two modes:
//   ?comment=<batch> — a whole batch; only UNUSED vouchers (uptime 0s), like Mikhmon.
//   ?users=<name1,name2,…> — exactly the ticked users, used or not (like Mikhmon's
//   per-user print).
// Variants: default (3 per row, landscape), qr (default + QR code of the login
// link, drawn with QRious like Mikhmon), small (5 per row, portrait).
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
$variant = (string)($_GET['variant'] ?? 'default');
if (!in_array($variant, ['default', 'qr', 'small'], true)) $variant = 'default';
$users = [];
$title = '';
try {
    $client = new Client(['host' => $router['host'], 'user' => $router['user'], 'pass' => $router['pass'], 'port' => intval($router['port'])]);
    $usersParam = (string)($_GET['users'] ?? '');
    if ($usersParam !== '') {
        $names = array_values(array_filter(array_map('trim', explode(',', $usersParam)), fn($n) => preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $n)));
        if (empty($names)) die('Bad users list.');
        foreach ($names as $nm) {
            $q = new Query('/ip/hotspot/user/print');
            $q->where('name', $nm);
            foreach ($client->query($q)->read() as $u) $users[] = $u;
        }
        $comments = array_values(array_unique(array_filter(array_map(fn($u) => (string)($u['comment'] ?? ''), $users))));
        $title = count($comments) === 1 ? $comments[0] : 'Vouchers-' . date('d.m.y');
    } else {
        $comment = (string)($_GET['comment'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $comment)) die('Bad batch comment.');
        $title = $comment;
        $q = new Query('/ip/hotspot/user/print');
        $q->where('comment', $comment);
        $q->where('uptime', '0s');
        foreach ($client->query($q)->read() as $u) {
            if ((string)($u['uptime'] ?? '') !== '0s') continue; // unused only, like Mikhmon
            $users[] = $u;
        }
    }
    // Validity per profile, from each profile's on-login script
    // (:put (",EXPMODE,PRICE,VALIDITY,SPRICE,,LOCK,") — index 3 = validity).
    $validMap = [];
    $pq = new Query('/ip/hotspot/user/profile/print');
    foreach ($client->query($pq)->read() as $pr) {
        if (!empty($pr['on-login'])) { $p = explode(',', (string)$pr['on-login']); $validMap[(string)($pr['name'] ?? '')] = trim($p[3] ?? ''); }
    }
} catch (Exception $e) { die('Cannot connect to router.'); }
$hotspot = !empty($router['hotspot_name']) ? $router['hotspot_name'] : $router['name'];
$dnsname = 'login.net';
?>
<!DOCTYPE html>
<html>
<head>
<title><?= htmlspecialchars($title) ?></title>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta http-equiv="pragma" content="no-cache" />
<script src="js/qrious.min.js"></script>
<style>
body{color:#000000;background-color:#FFFFFF;font-size:14px;font-family:'Helvetica',arial,sans-serif;margin:0px;-webkit-print-color-adjust:exact;}
table.voucher{display:inline-table;border:2px solid black;margin:2px;table-layout:fixed;}
@page{size:auto;margin-left:7mm;margin-right:3mm;margin-top:9mm;margin-bottom:3mm;}
@media print{table{page-break-after:auto}tr{page-break-inside:avoid;page-break-after:auto}td{page-break-inside:avoid;page-break-after:auto}thead{display:table-header-group}tfoot{display:table-footer-group}}
#num{float:right;display:inline-block;}
.qrc{width:72px;height:72px;}
</style>
</head>
<body onload="window.print()">
<?php if (empty($users)) { ?>
<p style="padding:20px">No vouchers found<?= $title !== '' ? ' for ' . htmlspecialchars($title) : '' ?>.</p>
<?php } ?>
<?php foreach ($users as $i => $u) { $n = $i + 1; $uname = (string)($u['name'] ?? ''); $pass = (string)($u['password'] ?? $uname); $uprofile = (string)($u['profile'] ?? ''); $uvalid = $validMap[$uprofile] ?? ''; $uexpiry = preg_match('/^(\d+)d$/i', $uvalid, $m) ? $m[1] . 'Days' : ($uvalid !== '' ? $uvalid : '-'); $batchNum = preg_match('/^vc-(\d+)/', (string)($u['comment'] ?? ''), $bm) ? $bm[1] : ''; $login = 'http://' . $dnsname . '/login?username=' . rawurlencode($uname) . '&password=' . rawurlencode($pass); ?>
<?php if ($variant === 'small') { ?>
<table class="voucher" style="width:185px;table-layout:fixed"><tr><td style="padding:4px 8px">
<table style="width:100%;border-collapse:collapse"><tr><td style="font-weight:700;text-align:left;padding:0"><?= htmlspecialchars($hotspot) ?></td><td style="font-weight:700;text-align:right;padding:0;white-space:nowrap">[<?= $n ?>]<?php if ($batchNum !== '') { ?> <span style="font-size:8px;color:#555"><?= htmlspecialchars($batchNum) ?></span><?php } ?></td></tr></table>
<hr style="border:0;border-top:1px solid #000;margin:4px 0">
<div style="text-align:center;font-size:12px">Kode Voucher</div>
<div style="border:1px solid #000;text-align:center;font-weight:700;font-size:18px;padding:2px;margin:3px 0;width:100%;box-sizing:border-box"><?= htmlspecialchars($uname) ?></div>
<div style="border:1px solid #000;text-align:center;font-weight:700;padding:2px;width:100%;box-sizing:border-box"><?= htmlspecialchars($uprofile) ?></div>
</td></tr></table>
<?php } elseif ($variant === 'qr') { ?>
<table class="voucher" style="width:230px;border-left:4px solid black"><tr><td style="padding:4px 8px">
<div style="display:flex;gap:6px">
<div style="flex:1;min-width:0;display:flex;flex-direction:column">
<div style="font-weight:700"><?= htmlspecialchars($hotspot) ?></div>
<div style="font-size:24px;font-weight:700;text-align:center;flex:1;display:flex;align-items:center;justify-content:center"><?= htmlspecialchars($uname) ?></div>
<div style="font-size:11px">Validity:<?= htmlspecialchars($uprofile) ?></div>
<div style="font-size:11px">Login: http://<?= htmlspecialchars($dnsname) ?></div>
</div>
<div style="flex:none;display:flex;flex-direction:column;align-items:flex-end;justify-content:space-between">
<canvas class="qrc" id="qr<?= $n ?>"></canvas>
<div style="font-size:11px;white-space:nowrap">[<?= $n ?>]<?php if ($batchNum !== '') { ?> <span style="font-size:8px;color:#555"><?= htmlspecialchars($batchNum) ?></span><?php } ?></div>
</div>
</div>
<script>(function(){if(window.QRious){new QRious({element:document.getElementById('qr<?= $n ?>'),value:<?= json_encode($login) ?>,size:256});}})();</script>
</td></tr></table>
<?php } else { ?>
<table class="voucher" style="width:230px"><tr><td style="padding:6px 10px">
<div style="display:flex;justify-content:space-between;align-items:flex-start"><span style="font-weight:700"><?= htmlspecialchars($hotspot) ?></span><img src="logo.png" alt="logo" style="width:64px;max-height:32px;object-fit:contain"></div>
<div style="text-align:center;font-size:22px;font-weight:700;margin:8px 0"><?= htmlspecialchars($uname) ?></div>
<div style="display:flex;justify-content:space-between;font-size:12px;margin-top:6px"><span>Expiry:<?= htmlspecialchars($uexpiry) ?><br>Login: http://<?= htmlspecialchars($dnsname) ?></span><span>[<?= $n ?>]<?php if ($batchNum !== '') { ?> <span style="font-size:8px;color:#555"><?= htmlspecialchars($batchNum) ?></span><?php } ?></span></div>
</td></tr></table>
<?php } ?>
<?php } ?>
</body>
</html>
