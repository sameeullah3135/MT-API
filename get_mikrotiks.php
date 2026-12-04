<?php
require 'auth.php';
require 'mikrotik_store.php';
header('Content-Type: application/json');

// Preferred: token via GET ?token=xxx (or POST JSON {token}).
// ?detail=1 also includes host/port/user per camp (never the password),
// for the Edit form and the Admin Panel. Default is identity/name only.
$token = $_GET['token'] ?? null;
if ($token === null) {
    $input = json_decode(file_get_contents('php://input'), true);
    $token = $input['token'] ?? null;
}

$username = getUsernameFromToken($token);

if ($username === null) {
    // Backward compat: legacy device id (user_id) with no token.
    $legacy = legacyUsernameFromUserId($_GET['user_id'] ?? ($input['user_id'] ?? null));
    if ($legacy !== null) {
        $username = $legacy;
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please login first.']);
        exit;
    }
}

// Admin sees EVERY user's MikroTik (with its owner) — only the admin
// and the user who added it can see a router. A normal user sees only
// his own list.
if (isAdminUsername($username)) {
    $detail = ($_GET['detail'] ?? ($input['detail'] ?? null)) == 1;
    $out = [];
    foreach (loadAllMikrotiks() as $m) {
        $pub = $detail ? mikrotikPublic($m) : ['identity' => (string)$m['identity'], 'name' => $m['name']];
        $pub['owner'] = $m['owner'];
        $out[] = $pub;
    }
    echo json_encode($out);
    exit;
}

$file = __DIR__ . '/data/mikrotiks_' . $username . '.json';
$list = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
if (!is_array($list)) $list = [];
$detail = ($_GET['detail'] ?? ($input['detail'] ?? null)) == 1;
$out = [];
foreach ($list as $m) {
    $out[] = $detail ? mikrotikPublic($m) : ['identity' => (string)$m['identity'], 'name' => $m['name']];
}
echo json_encode($out);
