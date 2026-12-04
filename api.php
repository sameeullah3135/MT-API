<?php
// MT-API — secure MikroTik API proxy. No router password ever leaves the server.
// All calls: POST JSON {token, identity, action, ...}
// Token = login token from login.php (same auth as Reset-App).
// Router = only one from THIS user's data/mikrotiks_<username>.json
require 'vendor/autoload.php';
require 'auth.php';
require 'mikrotik_store.php';
use RouterOS\Client;
use RouterOS\Query;

header('Content-Type: application/json');
set_time_limit(20);

function fail($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) fail('Invalid JSON.');
$username = getUsernameFromToken($input['token'] ?? null);
if ($username === null) fail('Please login first.', 401);

$action = $input['action'] ?? '';
$identity = (string)($input['identity'] ?? '');
if ($identity === '') fail('Select a router first.');

// Only this user's routers — except the admin, who may control any
// user's router (a router is visible only to its owner and the admin).
// Never trust a host/port sent from the browser.
$router = findRouterForUser($username, $identity);
if (!$router) fail('Invalid router selected.');

// Canonical router key — owner:identity. Identities restart at 1 per
// user, so the owner is part of the key. The sales log is per user, so
// each entry must carry this key, or one router's sales leak into
// another router's Sale Report (e.g. P-Food 5days showing on AL-Quoz).
$routerKey = strtolower($router['owner'] ?? $username) . ':' . (string)$router['identity'];

// RouterOS .id values look like *1, *2A — nothing else is allowed there.
function cleanId($id) {
    $id = trim((string)$id);
    return preg_match('/^\*[0-9A-Fa-f]+$/', $id) ? $id : null;
}
// Voucher / hotspot username: letters, digits, . _ -
function cleanName($name) {
    $name = trim((string)$name);
    return preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $name) ? $name : null;
}
// MAC address as RouterOS prints it: AA:BB:CC:DD:EE:FF.
function cleanMac($mac) {
    $mac = trim((string)$mac);
    return preg_match('/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/', $mac) ? strtoupper($mac) : null;
}
// Comma-separated IPs / CIDRs — for WireGuard allowed-address
// (e.g. "10.0.0.2/32" or "10.0.0.0/24, 192.168.1.0/24"). Returns the
// cleaned list or null.
function cleanCidrList($s) {
    $s = trim((string)$s);
    if ($s === '') return null;
    $out = [];
    foreach (array_map('trim', explode(',', $s)) as $part) {
        if ($part === '') continue;
        if (strpos($part, '/') !== false) {
            [$ip, $pre] = explode('/', $part, 2);
            if (!filter_var($ip, FILTER_VALIDATE_IP)) return null;
            $max = strpos($ip, ':') !== false ? 128 : 32;
            if (!preg_match('/^\d+$/', (string)$pre) || intval($pre) < 0 || intval($pre) > $max) return null;
            $out[] = $ip . '/' . intval($pre);
        } else {
            if (!filter_var($part, FILTER_VALIDATE_IP)) return null;
            $out[] = $part;
        }
    }
    return $out ? implode(',', $out) : null;
}
// Plain IPv4/IPv6 address (no CIDR, no range) — for IP Bindings.
function cleanIp($ip) {
    $ip = trim((string)$ip);
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
}

try {
    $client = new Client([
        'host' => $router['host'],
        'user' => $router['user'],
        'pass' => $router['pass'],
        'port' => intval($router['port']),
    ]);
} catch (Exception $e) {
    fail('Cannot connect to router: ' . $e->getMessage(), 502);
}

// Sales log — vouchers generated through MT-API are recorded here so the
// Sale Report can filter by date (Mikhmon's own log stays in Mikhmon).
function salesLogPath($username) { return __DIR__ . '/data/sales_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $username) . '.json'; }
function logSale($username, $row) {
    $f = salesLogPath($username); $log = [];
    if (is_file($f)) { $log = json_decode(file_get_contents($f), true) ?: []; }
    $log[] = $row; file_put_contents($f, json_encode($log));
}
// Mikhmon sale date — RouterOS 6 vs 7 formats:
// v6: "nov/01/2026" · v7.10+: "2026-11-01" · also "Nov/01/2026", "01-nov-2026", "2026/11/01".
function parseMikhmonDate($s) {
    $s = trim((string)$s);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $s, $m)) return $m[1] . '-' . $m[2] . '-' . $m[3];
    if (preg_match('/^(\d{4})\/(\d{2})\/(\d{2})/', $s, $m)) return $m[1] . '-' . $m[2] . '-' . $m[3];
    $mon = ['jan' => '01', 'feb' => '02', 'mar' => '03', 'apr' => '04', 'may' => '05', 'jun' => '06', 'jul' => '07', 'aug' => '08', 'sep' => '09', 'oct' => '10', 'nov' => '11', 'dec' => '12'];
    if (preg_match('/^([a-z]{3})\/(\d{1,2})\/(\d{4})/i', $s, $m) && isset($mon[strtolower($m[1])])) return $m[3] . '-' . $mon[strtolower($m[1])] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT);
    if (preg_match('/^(\d{1,2})-([a-z]{3})-(\d{4})/i', $s, $m) && isset($mon[strtolower($m[2])])) return $m[3] . '-' . $mon[strtolower($m[2])] . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
    if (preg_match('/^([a-z]{3})(\d{4})$/i', $s, $m) && isset($mon[strtolower($m[1])])) return $m[2] . '-' . $mon[strtolower($m[1])] . '-01';
    $t = strtotime($s);
    return $t ? date('Y-m-d', $t) : null;
}
// Parse one Mikhmon sale script from /system/script/print.
// Returns a sale row or null. Uses the script name first, then falls back
// to the script's owner (month, e.g. nov2026) and source (day) fields,
// because RouterOS 7 writes dates differently from RouterOS 6.
function parseSaleScript($s) {
    $name = (string)($s['name'] ?? '');
    $p = explode('-|-', $name);
    $row = null;
    if (count($p) >= 4) {
        $d = parseMikhmonDate($p[0]);
        if ($d !== null) $row = ['date' => $d, 'time' => $p[1] ?? '', 'username' => $p[2] ?? '', 'profile' => $p[7] ?? '', 'comment' => $p[8] ?? '', 'validity' => $p[6] ?? '', 'price' => floatval($p[3] ?? 0)];
    }
    if ($row === null) {
        // Fallback: owner = month id (nov2026), source = day (nov/01/2026 or 2026-11-01)
        $d = parseMikhmonDate((string)($s['source'] ?? ''));
        if ($d === null) $d = parseMikhmonDate((string)($s['owner'] ?? ''));
        if ($d !== null && count($p) >= 3) $row = ['date' => $d, 'time' => $p[1] ?? '', 'username' => $p[2] ?? '', 'profile' => $p[7] ?? '', 'comment' => $p[8] ?? '', 'validity' => $p[6] ?? '', 'price' => floatval($p[3] ?? 0)];
    }
    return $row;
}
// Selling price rule: 1 day = 1 AED. A sale whose stored price is 0 is
// priced from its validity (e.g. "30d") or its profile name ("30Days") —
// so a 30Days voucher = 30 AED, a 15Days voucher = 15 AED. A sale with
// a real price set keeps that price.
function saleDays($r) {
    $v = trim((string)($r['validity'] ?? ''));
    if ($v !== '' && preg_match('/^(\d+(?:\.\d+)?)\s*([dhwmy]?)/i', $v, $m)) {
        $n = floatval($m[1]);
        $u = strtolower($m[2]);
        return $u === 'h' ? $n / 24 : ($u === 'w' ? $n * 7 : ($u === 'm' ? $n * 30 : ($u === 'y' ? $n * 365 : $n)));
    }
    if (preg_match('/(\d+)\s*days?/i', (string)($r['profile'] ?? ''), $m)) return floatval($m[1]);
    return 0;
}
function salePrice($r) {
    $p = floatval($r['price'] ?? 0);
    return $p > 0 ? $p : saleDays($r) * 1.0;
}
// Mikhmon on-login script for a hotspot user profile.
// When a voucher logs in for the first time it sets the expiry (validity),
// and with expmode remc/ntfc (Remove/Notice & Record) it ALSO writes a
// sale script — /system/script add name="date-|-time-|-user-|-price-|-..."
// owner="month+year" source="date" comment="mikhmon" — which is exactly
// what the Sale Report reads. Date handling works on RouterOS 6
// ("nov/01/2026") and RouterOS 7.10+ ("2026-11-01").
function mikhmonOnLogin($name, $expmode, $validity, $price, $sprice, $lock) {
    $lockScript = ($lock === 'Enable') ? '; [:local mac $"mac-address"; /ip hotspot user set mac-address=$mac [find where name=$user]]' : '';
    $record = '; :local mac $"mac-address"; :local time [/system clock get time ]; /system script add name="$date-|-$time-|-$user-|-' . $price . '-|-$address-|-$mac-|-' . $validity . '-|-' . $name . '-|-$comment" owner="$month$year" source="$date" comment="mikhmon"';
    $dateLines = ':local date [ /system clock get date ]; :local year; :local month; :if ([:pick $date 4 5] = "-") do={ :set year [:pick $date 0 4]; :local mn [:pick $date 5 7]; :local mns [:toarray "jan,feb,mar,apr,may,jun,jul,aug,sep,oct,nov,dec"]; :set month ($mns->([:tonum $mn]-1)); } else={ :set year [:pick $date 7 11]; :set month [:pick $date 0 3]; };';
    $base = ':put (",' . $expmode . ',' . $price . ',' . $validity . ',' . $sprice . ',,' . $lock . ',"); {:local comment [ /ip hotspot user get [/ip hotspot user find where name="$user"] comment]; :local ucode [:pic $comment 0 2]; :if ($ucode = "vc" or $ucode = "up" or $comment = "") do={ ' . $dateLines . ' /sys sch add name="$user" disable=no start-date=$date interval="' . $validity . '"; :delay 5s; :local exp [ /sys sch get [ /sys sch find where name="$user" ] next-run]; :local getxp [len $exp]; :if ($getxp = 15) do={ :local d [:pic $exp 0 6]; :local t [:pic $exp 7 16]; :local s ("/"); :local exp ("$d$s$year $t"); /ip hotspot user set comment="$exp" [find where name="$user"];}; :if ($getxp = 8) do={ /ip hotspot user set comment="$date $exp" [find where name="$user"];}; :if ($getxp > 15) do={ /ip hotspot user set comment="$exp" [find where name="$user"];};:delay 5s; /sys sch remove [find where name="$user"]';
    if ($expmode === 'rem') return $base . $lockScript . '}}';
    if ($expmode === 'ntf') return $base . $lockScript . '}}';
    if ($expmode === 'remc') return $base . $record . $lockScript . '}}';
    if ($expmode === 'ntfc') return $base . $record . $lockScript . '}}';
    if ($expmode === '0' && $price !== '' && $price !== '0') return ':put (",,' . $price . ',,,noexp,' . $lock . ',")' . $lockScript;
    return '';
}
// Mikhmon "Monitor Profile" scheduler: removes/expires users of this profile
// whose expiry comment has passed. Runs every ~2 minutes.
function mikhmonMonitor($name, $mode) {
    return ':local dateint do={:local montharray ( "jan","feb","mar","apr","may","jun","jul","aug","sep","oct","nov","dec" );:local days [ :pick $d 4 6 ];:local month [ :pick $d 0 3 ];:local year [ :pick $d 7 11 ];:local monthint ([ :find $montharray $month]);:local month ($monthint + 1);:if ( [len $month] = 1) do={:local zero ("0");:return [:tonum ("$year$zero$month$days")];} else={:return [:tonum ("$year$month$days")];}}; :local timeint do={ :local hours [ :pick $t 0 2 ]; :local minutes [ :pick $t 3 5 ]; :return ($hours * 60 + $minutes) ; }; :local date [ /system clock get date ]; :local time [ /system clock get time ]; :local today [$dateint d=$date] ; :local curtime [$timeint t=$time] ; :foreach i in [ /ip hotspot user find where profile="' . $name . '" ] do={ :local comment [ /ip hotspot user get $i comment]; :local name [ /ip hotspot user get $i name]; :local gettime [:pic $comment 12 20]; :if ([:pic $comment 3] = "/" and [:pic $comment 6] = "/") do={:local expd [$dateint d=$comment] ; :local expt [$timeint t=$gettime] ; :if (($expd < $today and $expt < $curtime) or ($expd < $today and $expt > $curtime) or ($expd = $today and $expt < $curtime)) do={ [ /ip hotspot user ' . $mode . ' $i ]; [ /ip hotspot active remove [find where user=$name] ];}}}';
}
function q($client, $path, $args = []) {
    $query = new Query($path);
    foreach ($args as $k => $v) $query->equal($k, $v);
    return checkTrap($client->query($query)->read());
}
function qw($client, $path, $args = []) {
    // Like q(), but for PRINT commands: a print filter must use where()
    // (?key=value), not equal() (=key=value, which is only for add/set).
    // equal() on a print matches NOTHING — that is why voucher print found
    // no vouchers, and why profile validity always came back empty.
    $query = new Query($path);
    foreach ($args as $k => $v) $query->where($k, $v);
    return checkTrap($client->query($query)->read());
}
// ROOT CAUSE of the "VPN buttons don't work" reports: this library does
// NOT throw on a RouterOS !trap. Client::parseResponse() treats !trap
// exactly like !done, so a rejected set/remove comes back as ordinary
// data (['after']['message' => 'no such item']) and the action echoed
// success:true — the user saw a green "VPN user disabled." while the
// router had refused the change, so nothing moved. Detect the trap here
// and throw, so the router's real error reaches the user instead of a
// fake success. (A successful add returns ['after']['ret' => '*N'],
// which has no 'message' key, so it passes through untouched.)
function checkTrap($res) {
    if (is_array($res) && isset($res['after']['message'])) {
        throw new Exception('Router: ' . $res['after']['message']);
    }
    return $res;
}
// Row cap raised to 5000: routers hold 1000+ hotspot users, and the old
// 200-row cap hid most of them from the Users table, the Used/Not-Used
// counts and the profile rings (only the total was correct).
function rows($data) { return array_slice(is_array($data) ? $data : [], 0, 5000); }
// Board name for the model photo. On a CHR / x86 there is no routerboard
// menu at all — /system/routerboard/print returns only 'routerboard: no',
// so 'model' is empty and no photo ever matched (photos/chr.webp and the
// chr/x86 photos.json entries were never reached). /system/resource/print
// DOES report it: board-name 'CHR', architecture-name 'x86_64'.
// Fall back to board-name, then to 'x86' for x86_64 architecture.
function boardName($res, $board) {
    $m = trim((string)($board[0]['model'] ?? ''));
    if ($m !== '') return $m;
    $b = trim((string)($res[0]['board-name'] ?? ''));
    if ($b !== '') return $b;
    $a = strtolower(trim((string)($res[0]['architecture-name'] ?? '')));
    if (strpos($a, 'x86') === 0) return 'x86';
    return '';
}

try {
    switch ($action) {
        case 'status': {
            $id = q($client, '/system/identity/print');
            $res = q($client, '/system/resource/print');
            // CHR / x86 has NO routerboard menu — /system/routerboard/print
            // traps with "no such command prefix", which used to kill the
            // whole status check and mark the router Offline even though
            // it answers fine. Swallow it: boardName() falls back to the
            // resource board-name ("CHR") / architecture ("x86_64").
            $board = [];
            try { $board = q($client, '/system/routerboard/print'); } catch (Exception $e) { $board = []; }
            $r = $res[0] ?? [];
            echo json_encode(['success' => true,
                'identity' => $id[0]['name'] ?? $router['name'],
                'version' => $r['version'] ?? '',
                'board' => boardName($res, $board),
                'uptime' => $r['uptime'] ?? '',
                'cpu' => $r['cpu-load'] ?? '',
                'memory' => isset($r['free-memory'], $r['total-memory']) && $r['total-memory'] > 0
                    ? round(100 - ($r['free-memory'] / $r['total-memory'] * 100)) : '',
                'free_memory' => $r['free-memory'] ?? '',
                'total_memory' => $r['total-memory'] ?? '',
            ]);
            break;
        }
        case 'hotspot_users': {
            // Total must be the FULL /ip/hotspot/user count (e.g. 1009),
            // not the 200-row page shown in the table.
            $all = q($client, '/ip/hotspot/user/print');
            echo json_encode(['success' => true, 'data' => rows($all), 'total' => count($all)]);
            break;
        }
        case 'hotspot_active':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/active/print'))]);
            break;
        case 'cookies':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/cookie/print'))]);
            break;
        case 'hosts':
            // Hotspot Hosts — every device seen on the hotspot (MAC, IP,
            // authorized / bypassed), like Mikhmon's Hosts page.
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/host/print'))]);
            break;
        case 'host_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid host.');
            q($client, '/ip/hotspot/host/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Host removed.']);
            break;
        }
        case 'bindings':
            // Hotspot IP Bindings — MAC/IP pairs that bypass, block or
            // pass through the hotspot, like Mikhmon's IP Bindings page.
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/ip-binding/print'))]);
            break;
        case 'binding_add': {
            $mac = cleanMac($input['mac_address'] ?? '');
            if (!$mac) fail('Enter a valid MAC address (AA:BB:CC:DD:EE:FF).');
            $addr = cleanIp($input['address'] ?? '');
            if (!$addr) fail('Enter a valid IP address.');
            $args = ['mac-address' => $mac, 'address' => $addr, 'type' => 'regular'];
            if (($input['to_address'] ?? '') !== '') {
                $to = cleanIp($input['to_address']);
                if (!$to) fail('Enter a valid To Address, or leave it blank.');
                $args['to-address'] = $to;
            }
            if (($input['server'] ?? '') !== '') {
                $srv = cleanName($input['server']);
                if (!$srv) fail('Invalid server name.');
                $args['server'] = $srv;
            }
            if (in_array($input['type'] ?? 'regular', ['regular', 'bypassed', 'blocked'], true)) $args['type'] = $input['type'];
            if (trim((string)($input['comment'] ?? '')) !== '') $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            q($client, '/ip/hotspot/ip-binding/add', $args);
            echo json_encode(['success' => true, 'message' => "IP Binding $mac ($addr) added."]);
            break;
        }
        case 'binding_edit': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid binding.');
            $args = ['.id' => $id];
            if (($input['mac_address'] ?? '') !== '') {
                $mac = cleanMac($input['mac_address']);
                if (!$mac) fail('Enter a valid MAC address (AA:BB:CC:DD:EE:FF).');
                $args['mac-address'] = $mac;
            }
            if (($input['address'] ?? '') !== '') {
                $addr = cleanIp($input['address']);
                if (!$addr) fail('Enter a valid IP address.');
                $args['address'] = $addr;
            }
            if (($input['to_address'] ?? '') !== '') {
                $to = cleanIp($input['to_address']);
                if (!$to) fail('Enter a valid To Address.');
                $args['to-address'] = $to;
            }
            if (($input['server'] ?? '') !== '') {
                $srv = cleanName($input['server']);
                if (!$srv) fail('Invalid server name.');
                $args['server'] = $srv;
            }
            if (in_array($input['type'] ?? '', ['regular', 'bypassed', 'blocked'], true)) $args['type'] = $input['type'];
            if (isset($input['comment'])) $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            if (isset($input['disabled'])) $args['disabled'] = $input['disabled'] ? 'yes' : 'no';
            q($client, '/ip/hotspot/ip-binding/set', $args);
            echo json_encode(['success' => true, 'message' => 'IP Binding updated.']);
            break;
        }
        case 'binding_enable':
        case 'binding_disable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid binding.');
            q($client, '/ip/hotspot/ip-binding/set', ['.id' => $id, 'disabled' => $action === 'binding_disable' ? 'yes' : 'no']);
            echo json_encode(['success' => true, 'message' => $action === 'binding_disable' ? 'IP Binding disabled.' : 'IP Binding enabled.']);
            break;
        }
        case 'binding_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid binding.');
            q($client, '/ip/hotspot/ip-binding/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'IP Binding removed.']);
            break;
        }
        case 'sales_report': {
            // Like Mikhmon Selling Report — reads the USED vouchers from the
            // router itself, exactly like Mikhmon does: /system/script/print
            // ?comment=mikhmon. Each sale is a script whose name is
            // date-|-time-|-username-|-price-|-...-|-profile-|-comment.
            // Default: LAST month, 1st to last day. Custom: start/end dates.
            $lastFirst = date('Y-m-01', strtotime('first day of last month'));
            $lastEnd = date('Y-m-t', strtotime('last month'));
            $all = ($input['start'] ?? '') === 'all' || ($input['end'] ?? '') === 'all';
            $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($input['start'] ?? '')) ? $input['start'] : $lastFirst;
            $end = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($input['end'] ?? '')) ? $input['end'] : $lastEnd;
            $profFilter = cleanName($input['profile'] ?? '') ?: '';
            $rows = [];
            // RouterOS 7: the comment filter can miss scripts, so read ALL
            // scripts and pick out the Mikhmon sale ones by their name.
            $scripts = q($client, '/system/script/print');
            $samples = []; $parsedAll = 0;
            foreach ($scripts as $s) {
                if (count($samples) < 3) $samples[] = (string)($s['name'] ?? '');
                $r = parseSaleScript($s);
                if ($r === null) continue;
                $parsedAll++;
                if (!$all && ($r['date'] < $start || $r['date'] > $end)) continue;
                if ($profFilter !== '' && ($r['profile'] ?? '') !== $profFilter) continue;
                $rows[] = $r;
            }
            // Plus vouchers generated through MT-API (not yet logged in, so
            // not in Mikhmon's scripts yet). Dedupe by username+date+time.
            $seen = []; foreach ($rows as $r) $seen[$r['username'] . '|' . $r['date'] . '|' . $r['time']] = 1;
            $log = []; $f = salesLogPath($username);
            if (is_file($f)) $log = json_decode(file_get_contents($f), true) ?: [];
            foreach ($log as $r) { if ((string)($r['router'] ?? '') !== $routerKey) continue; $d = substr((string)($r['date'] ?? ''), 0, 10); if (($all || ($d >= $start && $d <= $end)) && ($profFilter === '' || ($r['profile'] ?? '') === $profFilter)) { $k = ($r['username'] ?? '') . '|' . $d . '|' . ($r['time'] ?? ''); if (!isset($seen[$k])) $rows[] = $r; } }
            usort($rows, fn($a, $b) => strcmp(($a['date'] ?? '') . ($a['time'] ?? ''), ($b['date'] ?? '') . ($b['time'] ?? '')));
            foreach ($rows as &$r) $r['price'] = salePrice($r);
            unset($r);
            $total = 0; foreach ($rows as $r) $total += floatval($r['price'] ?? 0);
            echo json_encode(['success' => true, 'data' => array_slice($rows, 0, 500), 'total' => count($rows), 'total_price' => $total, 'start' => $start, 'end' => $end, 'debug' => ['scripts_on_router' => count($scripts), 'parsed_sales' => $parsedAll, 'sample_script_names' => $samples]]);
            break;
        }
        case 'sales_by_profile': {
            // Sale by Profile — counted from /ip/hotspot/cookie.
            // A cookie is created when a voucher user logs in, so cookie
            // count per profile = vouchers actually sold/used, not just created.
            $users = q($client, '/ip/hotspot/user/print');
            $prof = []; foreach ($users as $u) $prof[$u['name'] ?? ''] = $u['profile'] ?? '';
            $counts = []; $total = 0;
            foreach (q($client, '/ip/hotspot/cookie/print') as $c) { $p = $prof[$c['user'] ?? ''] ?? ''; $counts[$p] = ($counts[$p] ?? 0) + 1; $total++; }
            $out = []; foreach ($counts as $p => $c) $out[] = ['profile' => $p, 'count' => $c];
            echo json_encode(['success' => true, 'data' => $out, 'total' => $total]);
            break;
        }
        case 'profile_counts': {
            // Users by Profile over the FULL /ip/hotspot/user list (e.g. 1009),
            // not just the first 200 rows shown in the table.
            $counts = [];
            foreach (q($client, '/ip/hotspot/user/print') as $u) { $p = $u['profile'] ?? ''; $counts[$p] = ($counts[$p] ?? 0) + 1; }
            $out = []; foreach ($counts as $p => $c) $out[] = ['profile' => $p, 'count' => $c];
            echo json_encode(['success' => true, 'data' => $out, 'total' => array_sum($counts)]);
            break;
        }
        case 'interfaces':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/interface/print'))]);
            break;
        case 'interface_traffic': {
            // Live TX/RX per interface. monitor-traffic once=true returns
            // rx/tx-bits-per-second. ALL interfaces — ether, bridge, vlan,
            // pppoe-out, VPNs, dial-ups — no limit.
            $ifs = q($client, '/interface/print');
            $out = [];
            foreach ($ifs as $if) {
                $name = $if['name'] ?? '';
                if ($name === '') continue;
                $tr = [];
                try { $t = q($client, '/interface/monitor-traffic', ['interface' => $name, 'once' => 'true']); $tr = $t[0] ?? []; }
                catch (Exception $e) { $tr = []; }
                $out[] = [
                    '.id' => $if['.id'] ?? '', 'name' => $name, 'type' => $if['type'] ?? '', 'running' => $if['running'] ?? '',
                    'disabled' => $if['disabled'] ?? 'no', 'mtu' => $if['mtu'] ?? '', 'comment' => $if['comment'] ?? '',
                    'rx' => intval($tr['rx-bits-per-second'] ?? 0), 'tx' => intval($tr['tx-bits-per-second'] ?? 0),
                    'rx_packets' => intval($tr['rx-packets-per-second'] ?? 0), 'tx_packets' => intval($tr['tx-packets-per-second'] ?? 0),
                    'rx_bytes' => $if['rx-byte'] ?? '', 'tx_bytes' => $if['tx-byte'] ?? '',
                ];
            }
            echo json_encode(['success' => true, 'data' => $out]);
            break;
        }
        case 'port_traffic': {
            // Live WAN + LAN traffic for the dashboard cards.
            // WAN/LAN interface names are saved with the router in NAS
            // (Add MikroTik asks for them). Falls back to ether1 / bridge.
            $ports = ['wan' => ($router['wan_if'] ?? '') ?: 'ether1', 'lan' => ($router['lan_if'] ?? '') ?: 'bridge'];
            if (!empty($router['wan2_if'])) $ports['wan2'] = $router['wan2_if'];
            $ifs = q($client, '/interface/print');
            $byName = [];
            foreach ($ifs as $if) { if (!empty($if['name'])) $byName[$if['name']] = $if; }
            $out = [];
            foreach ($ports as $kind => $name) {
                $tr = [];
                try { $t = q($client, '/interface/monitor-traffic', ['interface' => $name, 'once' => 'true']); $tr = $t[0] ?? []; }
                catch (Exception $e) { $tr = []; }
                $if = $byName[$name] ?? [];
                $rxBytes = floatval($if['rx-byte'] ?? 0); $txBytes = floatval($if['tx-byte'] ?? 0);
                $out[$kind] = [
                    'name' => $name, 'running' => $if['running'] ?? '',
                    'rx_bps' => intval($tr['rx-bits-per-second'] ?? 0), 'tx_bps' => intval($tr['tx-bits-per-second'] ?? 0),
                    'rx_mb' => round($rxBytes / 1048576, 2), 'tx_mb' => round($txBytes / 1048576, 2),
                ];
            }
            echo json_encode(['success' => true, 'data' => $out]);
            break;
        }
        case 'system_health': {
            // Voltage / temperature / fan — not every board reports these.
            try { $data = rows(q($client, '/system/health/print')); }
            catch (Exception $e) { $data = []; }
            echo json_encode(['success' => true, 'data' => $data,
                'message' => empty($data) ? 'This router does not report health sensors.' : '']);
            break;
        }
        case 'resources': {
            $res = q($client, '/system/resource/print');
            // Same CHR trap as in 'status' — no routerboard menu on CHR.
            $board = [];
            try { $board = q($client, '/system/routerboard/print'); } catch (Exception $e) { $board = []; }
            $r = $res[0] ?? [];
            echo json_encode(['success' => true, 'data' => [[
                'identity' => $router['name'], 'version' => $r['version'] ?? '', 'board' => boardName($res, $board),
                'architecture' => $r['architecture-name'] ?? '', 'cpu' => $r['cpu'] ?? '', 'cpu_count' => $r['cpu-count'] ?? '',
                'cpu_load' => $r['cpu-load'] ?? '', 'uptime' => $r['uptime'] ?? '',
                'free_memory' => $r['free-memory'] ?? '', 'total_memory' => $r['total-memory'] ?? '',
                'free_hdd' => $r['free-hdd-space'] ?? '', 'total_hdd' => $r['total-hdd-space'] ?? '',
                'bad_blocks' => $r['bad-blocks'] ?? '', 'write_sect_since_reboot' => $r['write-sect-since-reboot'] ?? '',
            ]]]);
            break;
        }
        case 'dhcp_leases':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/dhcp-server/lease/print'))]);
            break;
        case 'logs':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/log/print'))]);
            break;
        case 'profiles':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/user/profile/print'))]);
            break;

        case 'profile_valid': {
            // Mikhmon GetVP: validity / price / selling price / lock for one
            // profile, parsed from its on-login script
            // (:put (",EXPMODE,PRICE,VALIDITY,SPRICE,,LOCK,") — index 2=price,
            // 3=validity, 4=sprice, 6=lock). Plain profiles have no script.
            $name = cleanName($input['profile'] ?? 'default');
            $pr = qw($client, '/ip/hotspot/user/profile/print', ['name' => $name ?: 'default']);
            $validity = ''; $price = 0; $sprice = 0; $lock = '';
            if (!empty($pr[0]['on-login'])) { $p = explode(',', (string)$pr[0]['on-login']); $validity = trim($p[3] ?? ''); $price = floatval($p[2] ?? 0); $sprice = floatval($p[4] ?? 0); $lock = trim($p[6] ?? ''); }
            echo json_encode(['success' => true, 'validity' => $validity, 'price' => $price, 'sprice' => $sprice, 'lock' => $lock]);
            break;
        }

        case 'voucher_reset': {
            // Same reset as Reset-App: MAC -> 00:00:00:00:00:00, kick active, clear cookie, reset counters.
            $voucher = cleanName($input['voucher'] ?? '');
            if (!$voucher) fail('Enter a valid voucher number.');
            $users = q($client, '/ip/hotspot/user/print');
            $user = null;
            foreach ($users as $u) { if (($u['name'] ?? '') === $voucher) { $user = $u; break; } }
            if (!$user) fail("Voucher: $voucher not found");
            q($client, '/ip/hotspot/user/set', ['.id' => $user['.id'], 'mac-address' => '00:00:00:00:00:00']);
            foreach (q($client, '/ip/hotspot/active/print') as $a) {
                if (($a['user'] ?? '') === $voucher) { q($client, '/ip/hotspot/active/remove', ['.id' => $a['.id']]); break; }
            }
            foreach (q($client, '/ip/hotspot/cookie/print') as $c) {
                if (($c['user'] ?? '') === $voucher) { q($client, '/ip/hotspot/cookie/remove', ['.id' => $c['.id']]); break; }
            }
            q($client, '/ip/hotspot/user/reset-counters', ['.id' => $user['.id']]);
            echo json_encode(['success' => true, 'message' => "Voucher: $voucher Reset Success!"]);
            break;
        }
        case 'user_disable':
        case 'user_enable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid user.');
            q($client, '/ip/hotspot/user/set', ['.id' => $id, 'disabled' => $action === 'user_disable' ? 'yes' : 'no']);
            echo json_encode(['success' => true, 'message' => $action === 'user_disable' ? 'User disabled.' : 'User enabled.']);
            break;
        }
        case 'user_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid user.');
            q($client, '/ip/hotspot/user/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'User removed.']);
            break;
        }
        case 'interface_disable':
        case 'interface_enable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid interface.');
            q($client, $action === 'interface_disable' ? '/interface/disable' : '/interface/enable', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => $action === 'interface_disable' ? 'Interface disabled.' : 'Interface enabled.']);
            break;
        }
        case 'interface_edit': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid interface.');
            $set = ['.id' => $id];
            if (isset($input['name']) && $input['name'] !== '') {
                $nm = cleanName($input['name']);
                if (!$nm) fail('Invalid interface name.');
                $set['name'] = $nm;
            }
            if (isset($input['comment'])) $set['comment'] = (string)$input['comment'];
            if (isset($input['mtu']) && $input['mtu'] !== '') {
                if (!ctype_digit((string)$input['mtu'])) fail('MTU must be a number.');
                $set['mtu'] = (string)$input['mtu'];
            }
            q($client, '/interface/set', $set);
            echo json_encode(['success' => true, 'message' => 'Interface updated.']);
            break;
        }
        case 'active_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid session.');
            q($client, '/ip/hotspot/active/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Session kicked.']);
            break;
        }
        case 'cookie_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid cookie.');
            q($client, '/ip/hotspot/cookie/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Cookie removed.']);
            break;
        }
        // --- Full MikroTik control + Mikhmon ---
        case 'hotspot_servers':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/print'))]);
            break;
        case 'hotspot_server_profiles':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/hotspot/profile/print'))]);
            break;
        case 'ip_pool':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/pool/print'))]);
            break;
        case 'ppp_secrets': {
            // Status per secret — Online = currently connected (in
            // /ppp/active), Offline = enabled but not connected,
            // Disabled = turned off. The chips filter on this, like the
            // Users table (Used / Not-Used / Disabled / All).
            $online = [];
            try { foreach (q($client, '/ppp/active/print') as $a) { $n = $a['name'] ?? $a['user'] ?? ''; if ($n !== '') $online[strtolower($n)] = true; } } catch (Exception $e) { $online = []; }
            $data = rows(q($client, '/ppp/secret/print'));
            foreach ($data as &$r) {
                $dis = ($r['disabled'] ?? '') === 'true' || ($r['disabled'] ?? '') === 'yes';
                $r['_status'] = $dis ? 'Disabled' : (isset($online[strtolower($r['name'] ?? '')]) ? 'Online' : 'Offline');
            }
            unset($r);
            echo json_encode(['success' => true, 'data' => $data]);
            break;
        }
        case 'ppp_active': {
            // /ppp/active itself carries NO byte counters (only the
            // limit-bytes-in/out caps) — the live TX/RX lives on the
            // dynamic PPP interface. Its name is <service>-<username>
            // (e.g. <l2tp-2004>), NOT the username alone — the old
            // lookup by username never matched, so TX/RX stayed 0.
            // Try the plain username first, then <service>-<username>.
            // rx-byte/tx-byte are the session totals, monitor-traffic
            // gives the live rate (and needs the REAL interface name).
            $act = rows(q($client, '/ppp/active/print'));
            $ifs = [];
            try { $all = q($client, '/interface/print'); foreach ($all as $if) { if (!empty($if['name'])) $ifs[strtolower($if['name'])] = $if; } } catch (Exception $e) { $ifs = []; }
            foreach ($act as &$r) {
                $nm = $r['name'] ?? $r['user'] ?? '';
                $svc = strtolower($r['service'] ?? '');
                $if = $ifs[strtolower($nm)] ?? null;
                if (!$if && $svc !== '' && $nm !== '') $if = $ifs['<' . $svc . '-' . strtolower($nm) . '>'] ?? null;
                $r['rx_bytes'] = $if['rx-byte'] ?? 0;
                $r['tx_bytes'] = $if['tx-byte'] ?? 0;
                $r['rx'] = 0; $r['tx'] = 0;
                if ($if) {
                    $iname = $if['name'] ?? $nm;
                    try { $t = q($client, '/interface/monitor-traffic', ['interface' => $iname, 'once' => 'true']); $tr = $t[0] ?? []; $r['rx'] = intval($tr['rx-bits-per-second'] ?? 0); $r['tx'] = intval($tr['tx-bits-per-second'] ?? 0); }
                    catch (Exception $e) { /* rate stays 0 */ }
                }
            }
            unset($r);
            echo json_encode(['success' => true, 'data' => $act]);
            break;
        }
        // --- VPN: PPP secrets (PPTP / L2TP / SSTP / PPPoE / OVPN) ---
        case 'ppp_secret_add': {
            $name = cleanName($input['name'] ?? '');
            if (!$name) fail('Enter a valid username.');
            $pass = trim((string)($input['password'] ?? ''));
            if ($pass === '' || strlen($pass) > 64) fail('Enter a password (1-64 chars).');
            $svc = strtolower(trim((string)($input['service'] ?? 'pptp')));
            if (!in_array($svc, ['pptp', 'l2tp', 'sstp', 'pppoe', 'ovpn', 'any'], true)) $svc = 'pptp';
            $args = ['name' => $name, 'password' => $pass, 'service' => $svc, 'profile' => 'default'];
            $prof = cleanName($input['profile'] ?? '');
            if ($prof) $args['profile'] = $prof;
            if (($input['local_address'] ?? '') !== '') {
                $la = cleanIp($input['local_address']);
                if (!$la) fail('Enter a valid Local Address, or leave it blank.');
                $args['local-address'] = $la;
            }
            if (($input['remote_address'] ?? '') !== '') {
                $ra = cleanIp($input['remote_address']);
                if (!$ra) fail('Enter a valid Remote Address, or leave it blank.');
                $args['remote-address'] = $ra;
            }
            if (trim((string)($input['comment'] ?? '')) !== '') $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            q($client, '/ppp/secret/add', $args);
            echo json_encode(['success' => true, 'message' => "VPN user $name ($svc) added."]);
            break;
        }
        case 'ppp_secret_edit': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid VPN user.');
            $args = ['.id' => $id];
            $name = cleanName($input['name'] ?? '');
            if ($name) $args['name'] = $name;
            $pass = trim((string)($input['password'] ?? ''));
            if ($pass !== '') { if (strlen($pass) > 64) fail('Password must be 1-64 chars.'); $args['password'] = $pass; }
            $svc = strtolower(trim((string)($input['service'] ?? '')));
            if ($svc !== '' && in_array($svc, ['pptp', 'l2tp', 'sstp', 'pppoe', 'ovpn', 'any'], true)) $args['service'] = $svc;
            $prof = cleanName($input['profile'] ?? '');
            if ($prof) $args['profile'] = $prof;
            if (($input['local_address'] ?? '') !== '') {
                $la = cleanIp($input['local_address']);
                if (!$la) fail('Enter a valid Local Address.');
                $args['local-address'] = $la;
            }
            if (($input['remote_address'] ?? '') !== '') {
                $ra = cleanIp($input['remote_address']);
                if (!$ra) fail('Enter a valid Remote Address.');
                $args['remote-address'] = $ra;
            }
            if (isset($input['comment'])) $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            q($client, '/ppp/secret/set', $args);
            echo json_encode(['success' => true, 'message' => 'VPN user updated.']);
            break;
        }
        case 'ppp_secret_enable':
        case 'ppp_secret_disable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid VPN user.');
            q($client, '/ppp/secret/set', ['.id' => $id, 'disabled' => $action === 'ppp_secret_disable' ? 'yes' : 'no']);
            echo json_encode(['success' => true, 'message' => $action === 'ppp_secret_disable' ? 'VPN user disabled.' : 'VPN user enabled.']);
            break;
        }
        case 'ppp_secret_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid VPN user.');
            q($client, '/ppp/secret/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'VPN user deleted.']);
            break;
        }
        case 'ppp_active_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid session.');
            q($client, '/ppp/active/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'VPN session disconnected.']);
            break;
        }
        case 'interface_kick': {
            // Kick a live tunnel from the Interfaces page. A dynamic PPP
            // interface is named <service>-<username> (e.g. <l2tp-2004>),
            // so find the PPP Active session whose interface name
            // matches (or whose username matches, for the plain-name
            // case) and remove it — the tunnel drops and the client
            // can connect again. The interface itself is NOT disabled.
            $name = trim($input['name'] ?? '');
            if ($name === '') fail('Interface name required.');
            $want = strtolower($name);
            $act = q($client, '/ppp/active/print');
            $id = null;
            foreach ($act as $a) {
                $u = strtolower($a['name'] ?? '');
                $s = strtolower($a['service'] ?? '');
                if ($u === '') continue;
                if ($u === $want || ($s !== '' && ('<' . $s . '-' . $u . '>') === $want)) { $id = $a['.id'] ?? null; break; }
            }
            if ($id === null) fail('No active PPP session for ' . $name . '.');
            q($client, '/ppp/active/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Kicked ' . $name . ' — the client can connect again.']);
            break;
        }
        // --- VPN: WireGuard ---
        case 'wg_interfaces':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/interface/wireguard/print'))]);
            break;
        case 'wg_peers':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/interface/wireguard/peers/print'))]);
            break;
        case 'wg_peer_add': {
            $iface = cleanName($input['interface'] ?? '');
            if (!$iface) fail('Pick a WireGuard interface.');
            $key = trim((string)($input['public_key'] ?? ''));
            if (!preg_match('/^[A-Za-z0-9+\/=]{1,64}$/', $key)) fail('Enter a valid public key.');
            $allowed = cleanCidrList($input['allowed_address'] ?? '');
            if (!$allowed) fail('Enter a valid Allowed Address, e.g. 10.0.0.2/32.');
            $args = ['interface' => $iface, 'public-key' => $key, 'allowed-address' => $allowed];
            if (($input['endpoint_address'] ?? '') !== '') {
                $ep = cleanIp($input['endpoint_address']);
                if (!$ep) fail('Enter a valid Endpoint Address, or leave it blank.');
                $args['endpoint-address'] = $ep;
            }
            $epPort = intval($input['endpoint_port'] ?? 0);
            if ($epPort > 0) { if ($epPort > 65535) fail('Endpoint port must be 1-65535.'); $args['endpoint-port'] = $epPort; }
            $psk = trim((string)($input['preshared_key'] ?? ''));
            if ($psk !== '') { if (!preg_match('/^[A-Za-z0-9+\/=]{1,64}$/', $psk)) fail('Enter a valid preshared key.'); $args['preshared-key'] = $psk; }
            if (trim((string)($input['comment'] ?? '')) !== '') $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            q($client, '/interface/wireguard/peers/add', $args);
            echo json_encode(['success' => true, 'message' => 'WireGuard peer added.']);
            break;
        }
        case 'wg_peer_edit': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid WireGuard peer.');
            $args = ['.id' => $id];
            if (($input['allowed_address'] ?? '') !== '') {
                $allowed = cleanCidrList($input['allowed_address']);
                if (!$allowed) fail('Enter a valid Allowed Address, e.g. 10.0.0.2/32.');
                $args['allowed-address'] = $allowed;
            }
            if (($input['endpoint_address'] ?? '') !== '') {
                $ep = cleanIp($input['endpoint_address']);
                if (!$ep) fail('Enter a valid Endpoint Address.');
                $args['endpoint-address'] = $ep;
            }
            $epPort = intval($input['endpoint_port'] ?? 0);
            if ($epPort > 0) { if ($epPort > 65535) fail('Endpoint port must be 1-65535.'); $args['endpoint-port'] = $epPort; }
            if (isset($input['comment'])) $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            q($client, '/interface/wireguard/peers/set', $args);
            echo json_encode(['success' => true, 'message' => 'WireGuard peer updated.']);
            break;
        }
        case 'wg_peer_enable':
        case 'wg_peer_disable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid WireGuard peer.');
            q($client, '/interface/wireguard/peers/set', ['.id' => $id, 'disabled' => $action === 'wg_peer_disable' ? 'yes' : 'no']);
            echo json_encode(['success' => true, 'message' => $action === 'wg_peer_disable' ? 'WireGuard peer disabled.' : 'WireGuard peer enabled.']);
            break;
        }
        case 'wg_peer_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid WireGuard peer.');
            q($client, '/interface/wireguard/peers/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'WireGuard peer deleted.']);
            break;
        }
        // --- VPN: IPsec ---
        case 'ipsec_peers':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/ipsec/peer/print'))]);
            break;
        case 'ipsec_peer_enable':
        case 'ipsec_peer_disable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid IPsec peer.');
            q($client, '/ip/ipsec/peer/set', ['.id' => $id, 'disabled' => $action === 'ipsec_peer_disable' ? 'yes' : 'no']);
            echo json_encode(['success' => true, 'message' => $action === 'ipsec_peer_disable' ? 'IPsec peer disabled.' : 'IPsec peer enabled.']);
            break;
        }
        case 'ipsec_peer_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid IPsec peer.');
            q($client, '/ip/ipsec/peer/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'IPsec peer deleted.']);
            break;
        }
        case 'ipsec_policies':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/ipsec/policy/print'))]);
            break;
        case 'ipsec_policy_enable':
        case 'ipsec_policy_disable': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid IPsec policy.');
            q($client, '/ip/ipsec/policy/set', ['.id' => $id, 'disabled' => $action === 'ipsec_policy_disable' ? 'yes' : 'no']);
            echo json_encode(['success' => true, 'message' => $action === 'ipsec_policy_disable' ? 'IPsec policy disabled.' : 'IPsec policy enabled.']);
            break;
        }
        case 'ipsec_policy_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid IPsec policy.');
            q($client, '/ip/ipsec/policy/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'IPsec policy deleted.']);
            break;
        }
        case 'firewall':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/firewall/filter/print'))]);
            break;
        case 'address_list':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/firewall/address-list/print'))]);
            break;
        case 'queues':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/queue/simple/print'))]);
            break;
        case 'dhcp_servers':
            echo json_encode(['success' => true, 'data' => rows(q($client, '/ip/dhcp-server/print'))]);
            break;
        case 'profile_add': {
            $name = cleanName($input['name'] ?? '');
            if (!$name) fail('Enter a valid profile name.');
            $expmode = in_array($input['expmode'] ?? '0', ['0', 'rem', 'ntf', 'remc', 'ntfc'], true) ? $input['expmode'] : '0';
            $validity = preg_match('/^[0-9]+[smhdw]$/', (string)($input['validity'] ?? '')) ? $input['validity'] : '30d';
            $price = preg_match('/^[0-9]+$/', (string)($input['price'] ?? '')) ? $input['price'] : '0';
            $sprice = preg_match('/^[0-9]+$/', (string)($input['sprice'] ?? '')) ? $input['sprice'] : '0';
            $lock = ($input['lock'] ?? 'Disable') === 'Enable' ? 'Enable' : 'Disable';
            $args = ['name' => $name, 'status-autorefresh' => '1m', 'on-login' => mikhmonOnLogin($name, $expmode, $validity, $price, $sprice, $lock)];
            if (preg_match('/^[0-9]+[KMG]?\/[0-9]+[KMG]?$/', (string)($input['rate_limit'] ?? ''))) $args['rate-limit'] = $input['rate_limit'];
            if (preg_match('/^[0-9]+$/', (string)($input['shared_users'] ?? ''))) $args['shared-users'] = $input['shared_users'];
            if (preg_match('/^[0-9]+[smhd]$/', (string)($input['session_timeout'] ?? ''))) $args['session-timeout'] = $input['session_timeout'];
            if (($input['address_pool'] ?? '') !== '' && ($input['address_pool'] ?? '') !== 'none') $args['address-pool'] = $input['address_pool'];
            if (($input['parent_queue'] ?? '') !== '' && ($input['parent_queue'] ?? '') !== 'none') $args['parent-queue'] = $input['parent_queue'];
            q($client, '/ip/hotspot/user/profile/add', $args);
            // Mikhmon also adds a "Monitor Profile <name>" scheduler that
            // expires users of this profile — same script, same job.
            if ($expmode !== '0') {
                $mode = ($expmode === 'rem' || $expmode === 'remc') ? 'remove' : 'set limit-uptime=1s';
                q($client, '/system/scheduler/add', ['name' => $name, 'start-time' => '0' . rand(1, 5) . ':' . rand(10, 59) . ':' . rand(10, 59), 'interval' => '00:02:' . rand(10, 59), 'on-event' => mikhmonMonitor($name, $mode), 'disabled' => 'no', 'comment' => "Monitor Profile $name"]);
            }
            echo json_encode(['success' => true, 'message' => "Profile $name created with Mikhmon on-login script" . ($expmode === 'remc' || $expmode === 'ntfc' ? ' (sales are recorded).' : '.')]);
            break;
        }
        case 'profile_edit': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid profile.');
            $prof = qw($client, '/ip/hotspot/user/profile/print', ['.id' => $id]);
            $name = $prof[0]['name'] ?? cleanName($input['name'] ?? '');
            if (!$name) fail('Profile not found.');
            $expmode = in_array($input['expmode'] ?? '0', ['0', 'rem', 'ntf', 'remc', 'ntfc'], true) ? $input['expmode'] : '0';
            $validity = preg_match('/^[0-9]+[smhdw]$/', (string)($input['validity'] ?? '')) ? $input['validity'] : '30d';
            $price = preg_match('/^[0-9]+$/', (string)($input['price'] ?? '')) ? $input['price'] : '0';
            $sprice = preg_match('/^[0-9]+$/', (string)($input['sprice'] ?? '')) ? $input['sprice'] : '0';
            $lock = ($input['lock'] ?? 'Disable') === 'Enable' ? 'Enable' : 'Disable';
            $args = ['.id' => $id, 'on-login' => mikhmonOnLogin($name, $expmode, $validity, $price, $sprice, $lock)];
            if (preg_match('/^[0-9]+[KMG]?\/[0-9]+[KMG]?$/', (string)($input['rate_limit'] ?? ''))) $args['rate-limit'] = $input['rate_limit'];
            if (preg_match('/^[0-9]+$/', (string)($input['shared_users'] ?? ''))) $args['shared-users'] = $input['shared_users'];
            if (preg_match('/^[0-9]+[smhd]$/', (string)($input['session_timeout'] ?? ''))) $args['session-timeout'] = $input['session_timeout'];
            q($client, '/ip/hotspot/user/profile/set', $args);
            // Keep the Monitor Profile scheduler in sync with the new mode.
            $sched = qw($client, '/system/scheduler/print', ['comment' => "Monitor Profile $name"]);
            if ($expmode === '0') { if (!empty($sched)) q($client, '/system/scheduler/remove', ['.id' => $sched[0]['.id']]); }
            else {
                $mode = ($expmode === 'rem' || $expmode === 'remc') ? 'remove' : 'set limit-uptime=1s';
                if (!empty($sched)) q($client, '/system/scheduler/set', ['.id' => $sched[0]['.id'], 'on-event' => mikhmonMonitor($name, $mode), 'disabled' => 'no']);
                else q($client, '/system/scheduler/add', ['name' => $name, 'start-time' => '0' . rand(1, 5) . ':' . rand(10, 59) . ':' . rand(10, 59), 'interval' => '00:02:' . rand(10, 59), 'on-event' => mikhmonMonitor($name, $mode), 'disabled' => 'no', 'comment' => "Monitor Profile $name"]);
            }
            echo json_encode(['success' => true, 'message' => "Profile $name updated with Mikhmon on-login script."]);
            break;
        }
        case 'profile_remove': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid profile.');
            q($client, '/ip/hotspot/user/profile/remove', ['.id' => $id]);
            echo json_encode(['success' => true, 'message' => 'Profile removed.']);
            break;
        }
        case 'user_add': {
            $name = cleanName($input['name'] ?? '');
            $pass = cleanName($input['password'] ?? $name);
            if (!$name) fail('Enter a valid username.');
            $args = ['name' => $name, 'password' => $pass];
            if ($input['profile'] ?? '') { $p = cleanName($input['profile']); if ($p) $args['profile'] = $p; }
            if (preg_match('/^[0-9]+[smhd]$/', (string)($input['limit_uptime'] ?? ''))) $args['limit-uptime'] = $input['limit_uptime'];
            if (preg_match('/^[0-9]+$/', (string)($input['limit_bytes'] ?? ''))) $args['limit-bytes-total'] = $input['limit_bytes'];
            if (trim((string)($input['comment'] ?? '')) !== '') $args['comment'] = substr(trim((string)$input['comment']), 0, 64);
            q($client, '/ip/hotspot/user/add', $args);
            echo json_encode(['success' => true, 'message' => "User $name created."]);
            break;
        }
        case 'user_edit': {
            $id = cleanId($input['id'] ?? '');
            if (!$id) fail('Invalid user.');
            $args = ['.id' => $id];
            if (($input['password'] ?? '') !== '') { $p = cleanName($input['password']); if ($p) $args['password'] = $p; }
            if ($input['profile'] ?? '') { $p = cleanName($input['profile']); if ($p) $args['profile'] = $p; }
            if (preg_match('/^[0-9]+[smhd]$/', (string)($input['limit_uptime'] ?? ''))) $args['limit-uptime'] = $input['limit_uptime'];
            if (preg_match('/^[0-9]+$/', (string)($input['limit_bytes'] ?? ''))) $args['limit-bytes-total'] = $input['limit_bytes'];
            q($client, '/ip/hotspot/user/set', $args);
            echo json_encode(['success' => true, 'message' => 'User updated.']);
            break;
        }
        case 'voucher_generate': {
            // Mikhmon-style generate: Qty, Server, User Mode, Name Length,
            // Prefix, Character, Profile, Time Limit, Data Limit, Comment.
            $qty = intval($input['qty'] ?? 1); if ($qty < 1 || $qty > 500) fail('Quantity must be 1-500.');
            $prefix = preg_match('/^[A-Za-z0-9]{0,6}$/', (string)($input['prefix'] ?? '')) ? (string)$input['prefix'] : '';
            $len = intval($input['length'] ?? 4); if ($len < 1 || $len > 8) $len = 4;
            $profile = cleanName($input['profile'] ?? 'default');
            $server = cleanName($input['server'] ?? '');
            $mode = (($input['mode'] ?? 'vc') === 'up') ? 'up' : 'vc'; // up = Username & Password, vc = Username = Password
            $char = (string)($input['char'] ?? 'lower');
            $sets = [
                'lower' => 'abcdefghijklmnopqrstuvwxyz',
                'upper' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                'upplow' => 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ',
                'num' => '0123456789',
                'mix' => 'abcdefghijklmnopqrstuvwxyz0123456789',
                'mix1' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
                'mix2' => 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789',
            ];
            $set = $sets[$char] ?? $sets['lower'];
            $randStr = function ($n, $chars) { $s = ''; $l = strlen($chars); for ($i = 0; $i < $n; $i++) $s .= $chars[random_int(0, $l - 1)]; return $s; };
            $randNum = function ($n) use ($randStr) { return $randStr($n, '0123456789'); };
            // Time limit (e.g. 2h, 30m) and data limit (number x MB/GB).
            $tl = (string)($input['timelimit'] ?? $input['limit_uptime'] ?? '');
            $limitUptime = preg_match('/^[0-9]+[smhd]$/', $tl) ? $tl : '';
            $dl = intval($input['datalimit'] ?? $input['limit_bytes'] ?? 0);
            $mbgb = intval($input['mbgb'] ?? 1048576); if ($mbgb !== 1048576 && $mbgb !== 1073741824) $mbgb = 1048576;
            $limitBytes = $dl > 0 ? (string)($dl * $mbgb) : '';
            // Profile validity / price / lock come from the profile's on-login
            // script (Mikhmon format: :put (",EXPMODE,PRICE,VALIDITY,SPRICE,,LOCK,")
            // — index 2=price, 3=validity, 4=sprice, 6=lock). Plain profiles
            // have no script, so these stay empty. Used for the Last Generate
            // panel and the sale price.
            $profInfo = ['validity' => '', 'price' => 0, 'sprice' => 0, 'lock' => ''];
            $profRows = qw($client, '/ip/hotspot/user/profile/print', ['name' => $profile ?: 'default']);
            if (!empty($profRows[0]['on-login'])) { $p = explode(',', (string)$profRows[0]['on-login']); $profInfo = ['validity' => trim($p[3] ?? ''), 'price' => floatval($p[2] ?? 0), 'sprice' => floatval($p[4] ?? 0), 'lock' => trim($p[6] ?? '')]; }
            // Comment: vc-<batch>-<dd.mm.yy>-<Comment>, e.g. vc-561-12.01.26-DEC.
            // Batch is always auto = max vc-N on the router + 1. The last
            // part is the comment typed in the form (DEC, STAFF, TEST…);
            // when empty it falls back to the current month (DEC, JAN…).
            $batch = 0;
            $existing = []; foreach (q($client, '/ip/hotspot/user/print') as $u) { $existing[$u['name'] ?? ''] = true; if (preg_match('/^vc-(\d+)/', (string)($u['comment'] ?? ''), $m)) $batch = max($batch, intval($m[1])); }
            $batch++;
            $suffix = preg_match('/^[A-Za-z0-9]{1,12}$/', (string)($input['comment'] ?? '')) ? strtoupper((string)$input['comment']) : strtoupper(date('M'));
            $comment = 'vc-' . $batch . '-' . date('d.m.y') . '-' . $suffix;
            $created = []; $attempts = 0;
            // Mikhmon vc-mode (Username = Password): the code mixes letters
            // and digits — e.g. length 3 = 2 letters + 1 digit, length 6 = 3 + 3.
            $vcDigits = [3 => 1, 4 => 2, 5 => 2, 6 => 3, 7 => 3, 8 => 4];
            for ($i = 0; $i < $qty && $attempts < $qty * 20 + 20; $i++, $attempts++) {
                if ($mode === 'up') {
                    $code = $prefix . $randStr($len, $set);
                    $pass = $randNum($len);
                } else {
                    if ($char === 'num') $code = $prefix . $randNum($len);
                    elseif ($char === 'mix' || $char === 'mix1' || $char === 'mix2') $code = $prefix . $randStr($len, $set);
                    else { $d = $vcDigits[$len] ?? 0; $code = $prefix . $randStr(max(0, $len - $d), $set) . $randNum($d); }
                    $pass = $code;
                }
                if (isset($existing[$code])) { $i--; continue; }
                $args = ['name' => $code, 'password' => $pass, 'profile' => $profile ?: 'default', 'comment' => $comment];
                if ($server !== '' && strtolower($server) !== 'all') $args['server'] = $server;
                if ($limitUptime !== '') $args['limit-uptime'] = $limitUptime;
                if ($limitBytes !== '') $args['limit-bytes-total'] = $limitBytes;
                q($client, '/ip/hotspot/user/add', $args);
                logSale($username, ['date' => date('Y-m-d'), 'time' => date('H:i:s'), 'username' => $code, 'profile' => $args['profile'], 'comment' => $comment, 'price' => $profInfo['price'], 'router' => $routerKey]);
                $existing[$code] = true; $created[] = ['name' => $code, 'password' => $pass, 'profile' => $args['profile'], 'comment' => $comment];
            }
            echo json_encode(['success' => true, 'message' => count($created) . ' voucher(s) generated. Batch ' . $comment, 'batch' => $comment, 'code' => $batch, 'date' => date('d.m.y'), 'profile' => $profile ?: 'default', 'validity' => $profInfo['validity'], 'price' => $profInfo['price'], 'sprice' => $profInfo['sprice'], 'timelimit' => $limitUptime, 'datalimit' => $dl > 0 ? $dl . ' ' . ($mbgb === 1073741824 ? 'GB' : 'MB') : '', 'lock' => $profInfo['lock'], 'data' => $created]);
            break;
        }

        case 'reboot': {
            // Admin only — rebooting a router is destructive.
            if (!isAdminUsername($username)) fail('Admin only.', 403);
            if (($input['confirm'] ?? '') !== 'yes') fail('Confirm reboot first.');
            q($client, '/system/reboot');
            echo json_encode(['success' => true, 'message' => 'Reboot command sent.']);
            break;
        }
        default:
            fail('Unknown action.');
    }
} catch (Exception $e) {
    fail('Error: ' . $e->getMessage(), 502);
}
