<?php
// Edit a MikroTik (fix a wrong port/password/host).
// Any logged-in user may edit his OWN camp; the admin may edit ANY
// user's camp (identity "owner:1"). Ownership is enforced by
// findRouterForUser() — a normal user asking for another user's camp
// gets "not found". Keeps the same identity.
// POST JSON {token, identity, name, host, port, user, pass}
// Password: leave it blank to keep the old one — it is never sent back
// to the client, so the editor does not have to re-enter it to save.
require 'auth.php';
require 'mikrotik_store.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];

$username = getUsernameFromToken($input['token'] ?? null);
if ($username === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$identity = (string)($input['identity'] ?? '');
$router = findRouterForUser($username, $identity);
if (!$router) {
    echo json_encode(['success' => false, 'message' => 'MikroTik not found.']);
    exit;
}
$owner = $router['owner'] ?? $username;

$name = $input['name'] ?? '';
$host = $input['host'] ?? '';
$port = $input['port'] ?? 8728;
$user = $input['user'] ?? 'api';
$pass = $input['pass'] ?? '';
// Blank password = keep the old one.
if ($pass === '') $pass = $router['pass'] ?? '';
$wanIf = trim($input['wan_if'] ?? '');
$lanIf = trim($input['lan_if'] ?? '');
$wan2If = trim($input['wan2_if'] ?? '');
foreach (['wanIf','lanIf','wan2If'] as $v) { if ($$v !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,32}$/', $$v)) $$v = ''; }
$hotspotName = trim($input['hotspot_name'] ?? '');
if ($hotspotName !== '' && !preg_match('/^[A-Za-z0-9 ._\-]{1,32}$/', $hotspotName)) $hotspotName = '';

$err = validateMikrotikFields($name, $host, $port, $user, $pass);
if ($err !== '') {
    echo json_encode(['success' => false, 'message' => $err]);
    exit;
}

$list = loadMikrotiks($owner);
$idx = findMikrotikIndex($list, $identity);
if ($idx < 0) {
    echo json_encode(['success' => false, 'message' => 'MikroTik not found.']);
    exit;
}
foreach ($list as $i => $m) {
    if ($i !== $idx && strtolower($m['name']) === strtolower($name)) {
        echo json_encode(['success' => false, 'message' => 'Camp name already exists.']);
        exit;
    }
}

$list[$idx] = [
    'identity' => (string)$identity,
    'name' => $name,
    'host' => $host,
    'port' => $port,
    'user' => $user,
    'pass' => $pass,
    'wan_if' => $wanIf,
    'lan_if' => $lanIf,
    'wan2_if' => $wan2If,
    'hotspot_name' => $hotspotName === '' ? ($list[$idx]['hotspot_name'] ?? $name) : $hotspotName,
];
saveMikrotiks($owner, $list);
echo json_encode(['success' => true, 'message' => "MikroTik $name updated."]);
