<?php
// Shared router-check helper for the CLI crons (cron_alerts.php and
// cron_evening_report.php). No direct output — include with require.
// Uses the same RouterOS library as api.php (evilfreelancer/routeros-api-php)
// and the same sale-pricing rules as api.php's sales_report.
//
// Router identity: every router lives in data/mikrotiks_<username>.json
// with {identity, name, host, port, user, pass, wan_if, wan2_if, lan_if}.
// host may be a VPN address (11.11.11.x) OR a cloud address
// (xxxx.sn.mynetname.net) — the API host is only HOW we reach the
// router. VPN status is checked SEPARATELY, from the router's own
// L2TP/PPTP/PPPoE client, so a cloud-host router can still report
// "VPN: Connected (11.11.11.x)".

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mikrotik_store.php';
require_once __DIR__ . '/telegram.php';

// The RouterOS library lives in vendor/ (composer install on the
// server). If it is missing, fail with a clear message instead of a
// bare "failed to open stream" fatal.
if (!is_file(__DIR__ . '/vendor/autoload.php')) {
    fwrite(STDERR, "MT-API cron: vendor/autoload.php not found. Run 'composer install' in /var/www/html/MT-API/ first.\n");
    exit(1);
}
require_once __DIR__ . '/vendor/autoload.php';

use RouterOS\Client;
use RouterOS\Query;

date_default_timezone_set('Asia/Dubai');

// RouterOS booleans come back as "true"/"false" strings (see api.php isDis()).
function tgIsTrue($v) { return $v === 'yes' || $v === 'true' || $v === true; }

// Connect to one router. Returns a Client or null (never throws).
function tgConnectRouter($router) {
    try {
        return new Client([
            'host' => $router['host'],
            'user' => $router['user'],
            'pass' => $router['pass'],
            'port' => intval($router['port'] ?? 8728),
            'timeout' => 5,
        ]);
    } catch (Throwable $e) {
        return null;
    }
}

function tgQuery($client, $path) {
    $q = new Query($path);
    $res = $client->query($q)->read();
    if (is_array($res) && isset($res['after']['message'])) {
        throw new Exception('Router: ' . $res['after']['message']);
    }
    return is_array($res) ? $res : [];
}

// Check one router: online, WAN1/WAN2 running, VPN client state.
// Returns ['online'=>bool, 'error'=>string, 'wan'=>[name=>bool|null],
//          'wan2'=>[name=>bool|null], 'vpn'=>['state'=>..., 'detail'=>...]]
// vpn.state is 'connected', 'disconnected' or 'none' (no VPN client
// configured on this router — e.g. a direct/cloud router with no
// L2TP client — so it must NOT trigger a VPN alert).
function tgRouterCheck($router) {
    $out = ['online' => false, 'error' => '', 'wan' => [], 'wan2' => [], 'vpn' => ['state' => 'none', 'detail' => '']];
    $client = tgConnectRouter($router);
    if ($client === null) {
        $out['error'] = 'Cannot connect to router';
        return $out;
    }
    $out['online'] = true;
    try {
        $ifs = tgQuery($client, '/interface/print');
    } catch (Throwable $e) {
        $out['error'] = $e->getMessage();
        return $out;
    }
    $byName = [];
    foreach ($ifs as $if) {
        if (!empty($if['name'])) $byName[$if['name']] = $if;
    }
    $wanName = ($router['wan_if'] ?? '') !== '' ? $router['wan_if'] : 'ether1';
    $wan2Name = $router['wan2_if'] ?? '';
    $out['wan'] = [$wanName => isset($byName[$wanName]) ? tgIsTrue($byName[$wanName]['running'] ?? '') : null];
    if ($wan2Name !== '') {
        $out['wan2'] = [$wan2Name => isset($byName[$wan2Name]) ? tgIsTrue($byName[$wan2Name]['running'] ?? '') : null];
    }
    // VPN client state — from the router's own outgoing VPN clients.
    // Each print may trap (package not installed / no such item) — that
    // just means "no client of that type", not an error.
    $vpnClients = [];
    foreach (['/interface/l2tp-client/print', '/interface/pptp-client/print', '/interface/pppoe-client/print'] as $p) {
        try { foreach (tgQuery($client, $p) as $c) $vpnClients[] = $c; } catch (Throwable $e) { /* no such client type */ }
    }
    // Fallback: tunnel interfaces visible in /interface/print.
    if (empty($vpnClients)) {
        foreach ($ifs as $if) {
            $t = strtolower((string)($if['type'] ?? ''));
            if (in_array($t, ['l2tp-out', 'pptp-out', 'pppoe-out'], true)) $vpnClients[] = $if;
        }
    }
    $enabled = [];
    foreach ($vpnClients as $c) {
        if (!tgIsTrue($c['disabled'] ?? '')) $enabled[] = $c;
    }
    if (empty($vpnClients)) {
        $out['vpn'] = ['state' => 'none', 'detail' => 'No VPN client configured'];
    } elseif (empty($enabled)) {
        $out['vpn'] = ['state' => 'disconnected', 'detail' => 'VPN client disabled'];
    } else {
        $running = false; $names = [];
        foreach ($enabled as $c) {
            $names[] = $c['name'] ?? '';
            if (tgIsTrue($c['running'] ?? '')) $running = true;
        }
        $out['vpn'] = $running
            ? ['state' => 'connected', 'detail' => implode(', ', array_filter($names))]
            : ['state' => 'disconnected', 'detail' => implode(', ', array_filter($names))];
    }
    return $out;
}

// Count online hotspot users on a connected router.
function tgOnlineUsers($client) {
    try {
        $act = tgQuery($client, '/ip/hotspot/active/print');
        return count($act);
    } catch (Throwable $e) {
        return null;
    }
}

// --- Today's sales — same rules as api.php sales_report -------------------
// Mikhmon sale scripts: /system/script/print, name =
// date-|-time-|-user-|-price-|-...-|-validity-|-profile-|-comment.
// Price rule: 1 day = 1 AED. A sale with stored price 0 is priced from
// its validity ("30d") or profile name ("30Days").

function tgParseMikhmonDate($s) {
    $s = trim((string)$s);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) return $m[1] . '-' . $m[2] . '-' . $m[3];
    if (preg_match('/^(\d{4})\/(\d{2})\/(\d{2})/', $s, $m)) return $m[1] . '-' . $m[2] . '-' . $m[3];
    $mon = ['jan' => '01', 'feb' => '02', 'mar' => '03', 'apr' => '04', 'may' => '05', 'jun' => '06', 'jul' => '07', 'aug' => '08', 'sep' => '09', 'oct' => '10', 'nov' => '11', 'dec' => '12'];
    if (preg_match('/^([a-z]{3})\/(\d{1,2})\/(\d{4})/i', $s, $m) && isset($mon[strtolower($m[1])])) return $m[3] . '-' . $mon[strtolower($m[1])] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT);
    if (preg_match('/^(\d{1,2})-([a-z]{3})-(\d{4})/i', $s, $m) && isset($mon[strtolower($m[2])])) return $m[3] . '-' . $mon[strtolower($m[2])] . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
    $t = strtotime($s);
    return $t ? date('Y-m-d', $t) : null;
}

function tgParseSaleScript($s) {
    $name = (string)($s['name'] ?? '');
    $p = explode('-|-', $name);
    $row = null;
    if (count($p) >= 4) {
        $d = tgParseMikhmonDate($p[0]);
        if ($d !== null) $row = ['date' => $d, 'time' => $p[1] ?? '', 'username' => $p[2] ?? '', 'profile' => $p[7] ?? '', 'validity' => $p[6] ?? '', 'price' => floatval($p[3] ?? 0)];
    }
    if ($row === null) {
        $d = tgParseMikhmonDate((string)($s['source'] ?? ''));
        if ($d === null) $d = tgParseMikhmonDate((string)($s['owner'] ?? ''));
        if ($d !== null && count($p) >= 3) $row = ['date' => $d, 'time' => $p[1] ?? '', 'username' => $p[2] ?? '', 'profile' => $p[7] ?? '', 'validity' => $p[6] ?? '', 'price' => floatval($p[3] ?? 0)];
    }
    return $row;
}

function tgSaleDays($r) {
    $v = trim((string)($r['validity'] ?? ''));
    if ($v !== '' && preg_match('/^(\d+(?:\.\d+)?)\s*([dhwmy]?)/i', $v, $m)) {
        $n = floatval($m[1]); $u = strtolower($m[2]);
        return $u === 'h' ? $n / 24 : ($u === 'w' ? $n * 7 : ($u === 'm' ? $n * 30 : ($u === 'y' ? $n * 365 : $n)));
    }
    if (preg_match('/(\d+)\s*days?/i', (string)($r['profile'] ?? ''), $m)) return floatval($m[1]);
    return 0;
}

function tgSalePrice($r) {
    $p = floatval($r['price'] ?? 0);
    return $p > 0 ? $p : tgSaleDays($r) * 1.0;
}

// Today's sales for one router: ['count'=>int, 'total'=>float].
// Reads the router's Mikhmon sale scripts + this user's MT-API sales
// log (data/sales_<username>.json), deduped by username+date+time.
// $client may be null (router offline) — then only the local log counts.
function tgTodaySales($client, $ownerUsername, $routerKey, $today) {
    $rows = [];
    if ($client !== null) {
        try {
            foreach (tgQuery($client, '/system/script/print') as $s) {
                $r = tgParseSaleScript($s);
                if ($r !== null && $r['date'] === $today) $rows[] = $r;
            }
        } catch (Throwable $e) { /* router unreadable — log still counts */ }
    }
    $seen = [];
    foreach ($rows as $r) $seen[$r['username'] . '|' . $r['date'] . '|' . $r['time']] = 1;
    $f = __DIR__ . '/data/sales_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $ownerUsername) . '.json';
    if (is_file($f)) {
        $log = json_decode(file_get_contents($f), true) ?: [];
        foreach ($log as $r) {
            if ((string)($r['router'] ?? '') !== $routerKey) continue;
            $d = substr((string)($r['date'] ?? ''), 0, 10);
            if ($d !== $today) continue;
            $k = ($r['username'] ?? '') . '|' . $d . '|' . ($r['time'] ?? '');
            if (!isset($seen[$k])) $rows[] = $r;
        }
    }
    $total = 0;
    foreach ($rows as $r) $total += tgSalePrice($r);
    return ['count' => count($rows), 'total' => $total];
}
