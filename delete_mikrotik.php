<?php
// Delete a MikroTik.
// Any logged-in user may delete his OWN camp; the admin may delete ANY
// user's camp (identity "owner:1"). Ownership is enforced by
// findRouterForUser() — a normal user asking for another user's camp
// gets "not found".
// POST JSON {token, identity}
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
$list = loadMikrotiks($owner);
$idx = findMikrotikIndex($list, $router['identity']);
if ($idx < 0) {
    echo json_encode(['success' => false, 'message' => 'MikroTik not found.']);
    exit;
}
$name = $list[$idx]['name'];
array_splice($list, $idx, 1);
saveMikrotiks($owner, $list);
echo json_encode(['success' => true, 'message' => "MikroTik $name deleted."]);
