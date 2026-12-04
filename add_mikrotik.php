<?php
require 'auth.php';
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);

// Preferred: token in JSON body. Legacy: user_id with no token.
$username = getUsernameFromToken($input['token'] ?? null);
if ($username === null) {
    $username = legacyUsernameFromUserId($input['user_id'] ?? null);
}
if ($username === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$name = trim($input['name'] ?? '');
$host = trim($input['host'] ?? '');
$port = intval($input['port'] ?? 8728);
$user = trim($input['user'] ?? 'api');
$pass = $input['pass'] ?? '';
// WAN / LAN interface names, e.g. ether1 and bridge. Optional —
// used for the live WAN/LAN traffic cards on the dashboard.
$wanIf = trim($input['wan_if'] ?? '');
$lanIf = trim($input['lan_if'] ?? '');
$wan2If = trim($input['wan2_if'] ?? '');
foreach (['wanIf','lanIf','wan2If'] as $v) { if ($$v !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,32}$/', $$v)) $$v = ''; }
// Hotspot name printed at the top of voucher cards, e.g. 5G-INTERNET.
// Optional — defaults to the router name.
$hotspotName = trim($input['hotspot_name'] ?? '');
if ($hotspotName !== '' && !preg_match('/^[A-Za-z0-9 ._\-]{1,32}$/', $hotspotName)) $hotspotName = '';
if ($hotspotName === '') $hotspotName = $name;

if ($name === '' || $host === '' || $pass === '') {
    echo json_encode(['success' => false, 'message' => 'Name, host and password are required.']);
    exit;
}
if ($port <= 0 || $port > 65535) $port = 8728;
if (strpos($host, ':') !== false) {
    $parts = explode(':', $host);
    $host = $parts[0];
    if (intval($parts[1]) > 0) $port = intval($parts[1]);
}

if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0755, true);
$file = __DIR__ . '/data/mikrotiks_' . $username . '.json';
$list = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
if (!is_array($list)) $list = [];

foreach ($list as $m) {
    if (strtolower($m['name']) === strtolower($name)) {
        echo json_encode(['success' => false, 'message' => 'Camp name already exists.']);
        exit;
    }
}

$max = 0;
foreach ($list as $m) { $max = max($max, intval($m['identity'])); }
$identity = (string)($max + 1);

$list[] = [
    'identity' => $identity,
    'name' => $name,
    'host' => $host,
    'port' => $port,
    'user' => $user,
    'pass' => $pass,
    'wan_if' => $wanIf,
    'lan_if' => $lanIf,
    'wan2_if' => $wan2If,
    'hotspot_name' => $hotspotName,
];

file_put_contents($file, json_encode($list, JSON_PRETTY_PRINT));

// Auto-create a standalone Voucher Reset Terminal for this router:
// https://<domain>/<slug>/reset/ — same reset, camp fixed to this router.
require_once 'make_reset_app.php';
$resetApp = makeResetApp($username, $identity, $name, __DIR__ . '/data', __DIR__ . '/vendor/autoload.php');
$msg = "Camp $name added.";
if ($resetApp['ok']) $msg .= " Reset app: " . $resetApp['url'];
else $msg .= " (Reset app could not be created: " . $resetApp['error'] . ")";
echo json_encode(['success' => true, 'message' => $msg, 'identity' => $identity, 'name' => $name, 'reset_app_url' => $resetApp['ok'] ? $resetApp['url'] : null]);
