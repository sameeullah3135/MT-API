<?php
// Shared auth helper — no direct output. Include with require 'auth.php'.
// Users: data/users.json — list of {username, password_hash, is_admin, approved}
// Tokens: data/tokens.json — {token: {username, created}}
// MikroTiks are stored per username: data/mikrotiks_<username>.json
// Admin rule: the FIRST user ever registered is admin (is_admin=true).
// Approval rule: the first user (admin) is approved=true automatically.
// Every user after that is approved=false (pending) until the admin
// approves them. Users created by the admin are approved=true at once.
// NOTE: records made before approval existed have no "approved" field —
// treat a missing field as approved=true so existing accounts keep working.
// An admin can also be made manually: set "is_admin": true in data/users.json.

function authDataDir() {
    $dir = __DIR__ . '/data';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    return $dir;
}

function loadUsers() {
    $file = authDataDir() . '/users.json';
    if (!file_exists($file)) return [];
    $list = json_decode(file_get_contents($file), true);
    return is_array($list) ? $list : [];
}

function saveUsers($users) {
    file_put_contents(authDataDir() . '/users.json', json_encode(array_values($users), JSON_PRETTY_PRINT));
}

function loadTokens() {
    $file = authDataDir() . '/tokens.json';
    if (!file_exists($file)) return [];
    $tokens = json_decode(file_get_contents($file), true);
    return is_array($tokens) ? $tokens : [];
}

function saveTokens($tokens) {
    file_put_contents(authDataDir() . '/tokens.json', json_encode($tokens, JSON_PRETTY_PRINT));
}

// Password-reset tokens: data/reset_tokens.json — {token: {username, expires}}
function loadResetTokens() {
    $file = authDataDir() . '/reset_tokens.json';
    if (!file_exists($file)) return [];
    $tokens = json_decode(file_get_contents($file), true);
    return is_array($tokens) ? $tokens : [];
}

function saveResetTokens($tokens) {
    file_put_contents(authDataDir() . '/reset_tokens.json', json_encode($tokens, JSON_PRETTY_PRINT));
}

// Returns the username for a token, or null if invalid/empty.
function getUsernameFromToken($token) {
    $token = trim((string)($token ?? ''));
    if ($token === '') return null;
    $tokens = loadTokens();
    if (!isset($tokens[$token])) return null;
    return $tokens[$token]['username'] ?? null;
}

// Validate a username: lowercase a-z0-9_ only, 3-20 chars. Returns cleaned name or null.
function cleanUsername($username) {
    $username = strtolower(trim((string)($username ?? '')));
    if (!preg_match('/^[a-z0-9_]{3,20}$/', $username)) return null;
    return $username;
}

// Send a 401 JSON error and stop.
function authRequireToken($token) {
    $username = getUsernameFromToken($token);
    if ($username === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please login first.']);
        exit;
    }
    return $username;
}

// Find one user record by username (case-insensitive), or null.
function getUser($username) {
    $username = strtolower(trim((string)($username ?? '')));
    if ($username === '') return null;
    foreach (loadUsers() as $u) {
        if (strtolower($u['username']) === $username) return $u;
    }
    return null;
}

// True if this username is an admin.
function isAdminUsername($username) {
    $u = getUser($username);
    return $u !== null && !empty($u['is_admin']);
}

// True if this username is approved. A missing "approved" field (records
// made before approval existed) counts as approved, so existing accounts
// — including the admin already on the server — keep working.
function isApprovedUsername($username) {
    $u = getUser($username);
    if ($u === null) return false;
    return !isset($u['approved']) || !empty($u['approved']);
}

// Send a 401/403 JSON error and stop unless the token belongs to an admin.
// Token may come from a JSON body or GET ?token=. Returns the admin username.
function requireAdminToken($token) {
    $username = getUsernameFromToken($token);
    if ($username === null) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please login first.']);
        exit;
    }
    if (!isAdminUsername($username)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin only.']);
        exit;
    }
    return $username;
}

// Legacy fallback: a device ID (user_id) with no token.
// Kept so old device-ID files still work; new logins use username files.
function legacyUsernameFromUserId($userId) {
    $userId = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string)($userId ?? ''));
    return $userId === '' ? null : $userId;
}
