<?php
// Get ONE MikroTik, for the Edit form.
// Any logged-in user may fetch his OWN camp; the admin may fetch ANY
// user's camp (identity "owner:1"). Ownership is enforced by
// findRouterForUser() — a normal user asking for another user's camp
// gets "not found".
// POST JSON {token, identity}  (also accepts GET ?token=xxx&identity=1)
// Returns {success, mikrotik:{identity, name, host, port, user}}
// The password is NEVER returned — leave it blank on save to keep it.
require 'auth.php';
require 'mikrotik_store.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];
$token = $input['token'] ?? ($_GET['token'] ?? null);
$identity = (string)($input['identity'] ?? ($_GET['identity'] ?? ''));

$username = getUsernameFromToken($token);
if ($username === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$router = findRouterForUser($username, $identity);
if (!$router) {
    echo json_encode(['success' => false, 'message' => 'MikroTik not found.']);
    exit;
}
$pub = mikrotikPublic($router);
$pub['owner'] = $router['owner'] ?? $username;
echo json_encode(['success' => true, 'mikrotik' => $pub]);
