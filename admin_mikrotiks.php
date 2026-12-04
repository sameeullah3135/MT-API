<?php
// Admin-only MikroTik management for ANY user.
// POST JSON {token, action, username, identity, name, host, port, user, pass}
// Actions: list, add, edit, delete, assign, assign_multi, unassign
// list returns [{identity, name, host, port, user}] — NEVER the password.
// add creates a MikroTik directly for the given user (the admin picks the
// owner), so a user who has no router yet gets one without the admin
// having to add it under his own name and then assign it.
// edit/delete act on the target user's file, so the admin can fix a
// user's wrong port/password/host without logging in as that user.
// assign moves a router from one user to another (new identity in the
// target user's file) and updates its auto reset app config.
require 'auth.php';
require 'mikrotik_store.php';
require 'make_reset_app.php';
header('Content-Type: application/json');

// After an assign, the standalone reset app at /<slug>/reset/ still
// points at the old owner/identity — update its config so it keeps working.
function updateResetAppOwner($oldOwner, $oldIdentity, $newOwner, $newIdentity, $name) {
    $webRoot = dirname(__DIR__);
    $slug = resetAppSlug($name);
    foreach ([$slug, $slug . '-' . $oldIdentity] as $cand) {
        $cfgFile = $webRoot . '/' . $cand . '/reset/config.php';
        if (!is_file($cfgFile)) continue;
        $cfg = (function ($f) { return include $f; })($cfgFile);
        if (!is_array($cfg)) continue;
        if ((string)($cfg['identity'] ?? '') !== (string)$oldIdentity) continue;
        if (strtolower((string)($cfg['owner'] ?? '')) !== strtolower($oldOwner)) continue;
        $cfg['owner'] = $newOwner;
        $cfg['identity'] = (string)$newIdentity;
        file_put_contents($cfgFile, "<?php\n// Auto-generated for router \"" . addslashes($name) . "\" — regenerated when the router is re-added.\nreturn " . var_export($cfg, true) . ";\n");
        return;
    }
}

// Move one router from $from to $to (fresh identity in the target user's
// file). Returns ['ok'=>bool, 'message'=>...]. Used by assign and assign_multi.
function moveMikrotik($from, $identity, $to) {
    // "unassigned" is a valid target too — the pool of routers with no
    // user (data/mikrotiks_unassigned.json).
    if (getUser($to) === null && strtolower($to) !== 'unassigned') return ['ok' => false, 'message' => 'User not found.'];
    if (strtolower($to) === strtolower($from)) return ['ok' => false, 'message' => 'Already belongs to ' . $from . '.'];
    $list = loadMikrotiks($from);
    $idx = findMikrotikIndex($list, $identity);
    if ($idx < 0) return ['ok' => false, 'message' => 'MikroTik not found.'];
    $router = $list[$idx];
    $name = $router['name'];
    $newList = loadMikrotiks($to);
    foreach ($newList as $m) {
        if (strtolower($m['name']) === strtolower($name)) {
            return ['ok' => false, 'message' => $to . ' already has a camp named ' . $name . '.'];
        }
    }
    array_splice($list, $idx, 1);
    saveMikrotiks($from, $list);
    $max = 0;
    foreach ($newList as $m) { $max = max($max, intval($m['identity'])); }
    $router['identity'] = (string)($max + 1);
    $newList[] = $router;
    saveMikrotiks($to, $newList);
    updateResetAppOwner($from, $identity, $to, $router['identity'], $name);
    return ['ok' => true, 'message' => "MikroTik $name assigned to $to."];
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];
$token = $input['token'] ?? ($_GET['token'] ?? null);
requireAdminToken($token);

$action = trim($input['action'] ?? '');

// list_all: every user's MikroTiks, each with its owner. Admin only.
if ($action === 'list_all') {
    $out = [];
    foreach (loadAllMikrotiks() as $m) {
        $pub = mikrotikPublic($m);
        $pub['owner'] = $m['owner'];
        $out[] = $pub;
    }
    echo json_encode(['success' => true, 'mikrotiks' => $out]);
    exit;
}

// assign_multi: move several routers at once to one user.
// POST {items: [{username, identity}, ...], new_username}
if ($action === 'assign_multi') {
    $newUser = cleanUsername($input['new_username'] ?? '');
    if ($newUser === null) {
        echo json_encode(['success' => false, 'message' => 'Choose a user to assign to.']);
        exit;
    }
    if (getUser($newUser) === null) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    $items = $input['items'] ?? [];
    if (!is_array($items) || $items === []) {
        echo json_encode(['success' => false, 'message' => 'No MikroTiks selected.']);
        exit;
    }
    $moved = 0; $failed = [];
    foreach ($items as $it) {
        if (!is_array($it)) continue;
        $from = cleanUsername($it['username'] ?? '');
        if ($from === null || (getUser($from) === null && $from !== 'unassigned')) { $failed[] = 'unknown owner'; continue; }
        $r = moveMikrotik($from, (string)($it['identity'] ?? ''), $newUser);
        if ($r['ok']) $moved++; else $failed[] = $r['message'];
    }
    $msg = "Assigned $moved MikroTik(s) to $newUser.";
    if ($failed) $msg .= ' Failed: ' . implode(' | ', array_unique($failed));
    echo json_encode(['success' => $moved > 0, 'message' => $msg, 'moved' => $moved, 'failed' => $failed]);
    exit;
}

$target = cleanUsername($input['username'] ?? '');
if ($target === null) {
    echo json_encode(['success' => false, 'message' => 'Username is required.']);
    exit;
}
// "unassigned" is a valid owner too — the pool of routers with no user
// (data/mikrotiks_unassigned.json), so the admin can edit/delete/assign
// a router that was un-assigned.
if (getUser($target) === null && $target !== 'unassigned') {
    echo json_encode(['success' => false, 'message' => 'User not found.']);
    exit;
}

if ($action === 'list') {
    $out = [];
    foreach (loadMikrotiks($target) as $m) $out[] = mikrotikPublic($m);
    echo json_encode(['success' => true, 'mikrotiks' => $out]);
    exit;
}

// add: create a MikroTik directly for the given user (admin picks the
// owner). Same fields as the normal Add MikroTik form, plus the auto
// reset app for that owner. Admin only (requireAdminToken above).
if ($action === 'add') {
    $name = $input['name'] ?? '';
    $host = $input['host'] ?? '';
    $port = $input['port'] ?? 8728;
    $user = $input['user'] ?? 'api';
    $pass = $input['pass'] ?? '';
    $err = validateMikrotikFields($name, $host, $port, $user, $pass);
    if ($err !== '') {
        echo json_encode(['success' => false, 'message' => $err]);
        exit;
    }
    $wanIf = trim($input['wan_if'] ?? '');
    $wan2If = trim($input['wan2_if'] ?? '');
    $lanIf = trim($input['lan_if'] ?? '');
    foreach (['wanIf','wan2If','lanIf'] as $v) { if ($$v !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,32}$/', $$v)) $$v = ''; }
    $hotspotName = trim($input['hotspot_name'] ?? '');
    if ($hotspotName !== '' && !preg_match('/^[A-Za-z0-9 ._\-]{1,32}$/', $hotspotName)) $hotspotName = '';
    if ($hotspotName === '') $hotspotName = $name;
    $list = loadMikrotiks($target);
    foreach ($list as $m) {
        if (strtolower($m['name']) === strtolower($name)) {
            echo json_encode(['success' => false, 'message' => $target . ' already has a camp named ' . $name . '.']);
            exit;
        }
    }
    $max = 0;
    foreach ($list as $m) { $max = max($max, intval($m['identity'])); }
    $identity = (string)($max + 1);
    $list[] = [
        'identity' => $identity,
        'name' => $name, 'host' => $host, 'port' => $port,
        'user' => $user, 'pass' => $pass,
        'wan_if' => $wanIf, 'wan2_if' => $wan2If, 'lan_if' => $lanIf,
        'hotspot_name' => $hotspotName,
    ];
    saveMikrotiks($target, $list);
    $resetApp = makeResetApp($target, $identity, $name, __DIR__ . '/data', __DIR__ . '/vendor/autoload.php');
    $msg = "Camp $name added for $target.";
    if ($resetApp['ok']) $msg .= " Reset app: " . $resetApp['url'];
    else $msg .= " (Reset app could not be created: " . $resetApp['error'] . ")";
    echo json_encode(['success' => true, 'message' => $msg, 'identity' => $identity, 'name' => $name, 'reset_app_url' => $resetApp['ok'] ? $resetApp['url'] : null]);
    exit;
}

if ($action === 'edit') {
    $identity = (string)($input['identity'] ?? '');
    $list = loadMikrotiks($target);
    $idx = findMikrotikIndex($list, $identity);
    if ($idx < 0) {
        echo json_encode(['success' => false, 'message' => 'MikroTik not found.']);
        exit;
    }
    $name = $input['name'] ?? '';
    $host = $input['host'] ?? '';
    $port = $input['port'] ?? 8728;
    $user = $input['user'] ?? 'api';
    $pass = $input['pass'] ?? '';
    // Blank password = keep the old one — no need to re-enter it.
    if ($pass === '') $pass = $list[$idx]['pass'] ?? '';
    $err = validateMikrotikFields($name, $host, $port, $user, $pass);
    if ($err !== '') {
        echo json_encode(['success' => false, 'message' => $err]);
        exit;
    }
    foreach ($list as $i => $m) {
        if ($i !== $idx && strtolower($m['name']) === strtolower($name)) {
            echo json_encode(['success' => false, 'message' => 'Camp name already exists.']);
            exit;
        }
    }
    $wanIf = trim($input['wan_if'] ?? $list[$idx]['wan_if'] ?? '');
    $wan2If = trim($input['wan2_if'] ?? $list[$idx]['wan2_if'] ?? '');
    $lanIf = trim($input['lan_if'] ?? $list[$idx]['lan_if'] ?? '');
    foreach (['wanIf','wan2If','lanIf'] as $v) { if ($$v !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,32}$/', $$v)) $$v = ''; }
    $hotspotName = trim($input['hotspot_name'] ?? $list[$idx]['hotspot_name'] ?? '');
    if ($hotspotName !== '' && !preg_match('/^[A-Za-z0-9 ._\-]{1,32}$/', $hotspotName)) $hotspotName = $list[$idx]['hotspot_name'] ?? '';
    if ($hotspotName === '') $hotspotName = $name;
    $list[$idx] = [
        'identity' => (string)$identity,
        'name' => $name, 'host' => $host, 'port' => $port,
        'user' => $user, 'pass' => $pass,
        'wan_if' => $wanIf, 'wan2_if' => $wan2If, 'lan_if' => $lanIf,
        'hotspot_name' => $hotspotName,
    ];
    saveMikrotiks($target, $list);
    echo json_encode(['success' => true, 'message' => "MikroTik $name updated for $target."]);
    exit;
}

if ($action === 'delete') {
    $identity = (string)($input['identity'] ?? '');
    $list = loadMikrotiks($target);
    $idx = findMikrotikIndex($list, $identity);
    if ($idx < 0) {
        echo json_encode(['success' => false, 'message' => 'MikroTik not found.']);
        exit;
    }
    $name = $list[$idx]['name'];
    array_splice($list, $idx, 1);
    saveMikrotiks($target, $list);
    echo json_encode(['success' => true, 'message' => "MikroTik $name deleted for $target."]);
    exit;
}

if ($action === 'assign') {
    $newUser = cleanUsername($input['new_username'] ?? '');
    if ($newUser === null) {
        echo json_encode(['success' => false, 'message' => 'Choose a user to assign to.']);
        exit;
    }
    $r = moveMikrotik($target, (string)($input['identity'] ?? ''), $newUser);
    echo json_encode(['success' => $r['ok'], 'message' => $r['message']]);
    exit;
}

// unassign: move a router from its user into the unassigned pool
// (data/mikrotiks_unassigned.json). It stays visible to the admin and
// can be assigned to a user later — it is NOT deleted.
if ($action === 'unassign') {
    $identity = (string)($input['identity'] ?? '');
    $src = loadMikrotiks($target);
    $idx = findMikrotikIndex($src, $identity);
    $nm = $idx >= 0 ? ($src[$idx]['name'] ?? 'MikroTik') : 'MikroTik';
    $r = moveMikrotik($target, $identity, 'unassigned');
    echo json_encode(['success' => $r['ok'], 'message' => $r['ok'] ? "MikroTik $nm un-assigned." : $r['message']]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action. Use list, edit, delete, assign, assign_multi or unassign.']);
