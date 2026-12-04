<?php
// List the interface names on a MikroTik, for the WAN / WAN 2 / LAN
// dropdowns in the Add MikroTik form. The router is not saved yet, so
// the host/user/password are sent with this one request only and are
// never stored. Login token required.
require 'vendor/autoload.php';
require 'auth.php';
require 'mikrotik_store.php';
use RouterOS\Client;
use RouterOS\Query;
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];
$username = getUsernameFromToken($input['token'] ?? null);
if ($username === null) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login first.']);
    exit;
}

$host = trim($input['host'] ?? '');
$port = intval($input['port'] ?? 8728);
$user = trim($input['user'] ?? 'api');
$pass = $input['pass'] ?? '';
if ($host === '' || $pass === '') {
    echo json_encode(['success' => false, 'message' => 'Type the host, user and password first, then load interfaces.']);
    exit;
}
parseMikrotikHostPort($host, $port);

try {
    $client = new Client(['host' => $host, 'user' => $user, 'pass' => $pass, 'port' => $port]);
    $rows = $client->query(new Query('/interface/print'))->read();
    $out = [];
    foreach ($rows as $r) {
        if (empty($r['name'])) continue;
        $out[] = ['name' => $r['name'], 'type' => $r['type'] ?? '', 'running' => $r['running'] ?? ''];
    }
    echo json_encode(['success' => true, 'interfaces' => $out]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Cannot connect to router: ' . $e->getMessage()]);
}
