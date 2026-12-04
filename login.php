<?php
require 'auth.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$username = cleanUsername($input['username'] ?? '');
$password = (string)($input['password'] ?? '');

if ($username === null || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Wrong username or password.']);
    exit;
}

$users = loadUsers();
$found = null;
foreach ($users as $u) {
    if (strtolower($u['username']) === strtolower($username)) { $found = $u; break; }
}

if (!$found || !password_verify($password, $found['password_hash'])) {
    // Do not say which one was wrong.
    echo json_encode(['success' => false, 'message' => 'Wrong username or password.']);
    exit;
}

// Pending users cannot log in until the admin approves them. Records made
// before approval existed have no "approved" field — treat those as approved.
if (isset($found['approved']) && empty($found['approved'])) {
    echo json_encode(['success' => false, 'message' => 'Your account is waiting for admin approval. Please contact the admin.']);
    exit;
}

$token = bin2hex(random_bytes(32));
$tokens = loadTokens();
$tokens[$token] = ['username' => $found['username'], 'created' => date('c')];
saveTokens($tokens);

echo json_encode([
    'success' => true,
    'message' => 'Login successful.',
    'token' => $token,
    'username' => $found['username'],
    'is_admin' => !empty($found['is_admin'])
]);
