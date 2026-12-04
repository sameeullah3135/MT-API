<?php
// Shared MikroTik store helper — no direct output. Include with require.
// MikroTiks are stored per username: data/mikrotiks_<username>.json
// Each entry: {identity, name, host, port, user, pass}
// The password ("pass") is NEVER sent to the browser/app in list/detail
// responses — only host/port/user are shown, so anyone editing a router
// must re-enter its password to save.

function mikrotikFile($username) {
    $username = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string)$username);
    return __DIR__ . '/data/mikrotiks_' . $username . '.json';
}

function loadMikrotiks($username) {
    $file = mikrotikFile($username);
    if (!file_exists($file)) return [];
    $list = json_decode(file_get_contents($file), true);
    return is_array($list) ? $list : [];
}

// All users' MikroTiks, each with its owner. Admin only — a normal
// user must only ever see his own list (loadMikrotiks above).
function loadAllMikrotiks() {
    $out = [];
    foreach (glob(__DIR__ . '/data/mikrotiks_*.json') as $file) {
        $owner = preg_replace('/^mikrotiks_|\.json$/', '', basename($file));
        $list = json_decode(file_get_contents($file), true);
        if (!is_array($list)) continue;
        foreach ($list as $m) { $m['owner'] = $owner; $out[] = $m; }
    }
    return $out;
}

function saveMikrotiks($username, $list) {
    if (!is_dir(__DIR__ . '/data')) mkdir(__DIR__ . '/data', 0755, true);
    file_put_contents(mikrotikFile($username), json_encode(array_values($list), JSON_PRETTY_PRINT));
}

// Public view of one router — no password.
function mikrotikPublic($m) {
    return [
        'identity' => (string)$m['identity'],
        'name' => $m['name'],
        'host' => $m['host'],
        'port' => intval($m['port']),
        'user' => $m['user'],
        'wan_if' => $m['wan_if'] ?? '',
        'lan_if' => $m['lan_if'] ?? '',
        'wan2_if' => $m['wan2_if'] ?? '',
    ];
}

// Split "host:port" typed into the host field. $host/$port are updated.
function parseMikrotikHostPort(&$host, &$port) {
    if (strpos($host, ':') !== false) {
        $parts = explode(':', $host);
        $host = trim($parts[0]);
        if (intval($parts[1]) > 0) $port = intval($parts[1]);
    }
    if ($port <= 0 || $port > 65535) $port = 8728;
}

// Validate the fields shared by add/edit. Returns an error string or ''.
// $name/$host/$port/$user/$pass are passed by reference and normalised.
function validateMikrotikFields(&$name, &$host, &$port, &$user, &$pass) {
    $name = trim($name);
    $host = trim($host);
    $port = intval($port);
    $user = trim($user) === '' ? 'api' : trim($user);
    if ($name === '' || $host === '' || $pass === '') {
        return 'Name, host and password are required.';
    }
    parseMikrotikHostPort($host, $port);
    if ($host === '') return 'Host is required.';
    return '';
}

// Find the router a user may use. Identity is plain ("1") for his own
// router. The admin may pass "owner:1" to use another user's router —
// identities restart at 1 per user, so the owner is needed to tell them
// apart. Returns the router array or null.
function findRouterForUser($username, $identity) {
    $identity = (string)$identity;
    $owner = null;
    if (strpos($identity, ':') !== false) {
        [$owner, $identity] = explode(':', $identity, 2);
        $owner = preg_replace('/[^a-z0-9_]/', '', strtolower($owner));
    }
    if ($owner !== null && $owner !== '' && $owner !== strtolower($username)) {
        if (!isAdminUsername($username)) return null;
        foreach (loadMikrotiks($owner) as $m) {
            if ((string)$m['identity'] === $identity) { $m['owner'] = $owner; return $m; }
        }
        return null;
    }
    foreach (loadMikrotiks($username) as $m) {
        if ((string)$m['identity'] === $identity) { $m['owner'] = strtolower($username); return $m; }
    }
    return null;
}

// Find the index of a router by identity, or -1.
function findMikrotikIndex($list, $identity) {
    foreach ($list as $i => $m) {
        if ((string)$m['identity'] === (string)$identity) return $i;
    }
    return -1;
}
