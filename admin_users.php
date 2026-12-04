<?php
// Admin endpoint — only an admin token can use it.
// POST JSON {token, action, username, password, new_password, new_username, is_admin}
// Actions: list, add, approve, reject, set_password, edit, delete
// edit renames (new_username), changes password (new_password) and/or
// toggles admin (is_admin) — any field may be left unchanged.
// Never returns password hashes.
require 'auth.php';
require 'telegram.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];
$token = $input['token'] ?? ($_GET['token'] ?? null);
$admin = requireAdminToken($token);

$action = trim($input['action'] ?? '');
$target = cleanUsername($input['username'] ?? '');
$newPassword = (string)($input['new_password'] ?? '');
$password = (string)($input['password'] ?? '');

if ($action === 'list') {
    $pending = loadTelegramPending();
    $out = [];
    foreach (loadUsers() as $u) {
        // Missing "approved" (old records) counts as approved.
        $row = [
            'username' => $u['username'],
            'email' => $u['email'] ?? '',
            'is_admin' => !empty($u['is_admin']),
            'approved' => !isset($u['approved']) || !empty($u['approved']),
            'telegram_username' => (string)($u['telegram_username'] ?? ''),
            'telegram_chat_id' => $u['telegram_chat_id'] ?? null,
            'telegram_linked' => !empty($u['telegram_chat_id']),
        ];
        // Pending users: show their OTP + deep link so the admin can
        // send it to them (e.g. on WhatsApp). Admin-only endpoint, so
        // the OTP is never exposed to other users.
        $p = $pending[strtolower($u['username'])] ?? null;
        if ($p !== null && !empty($p['otp'])) {
            $row['otp'] = (string)$p['otp'];
            $row['otp_expires_at'] = (int)($p['expires_at'] ?? 0);
            $row['telegram_link'] = telegramDeepLink($p['otp']);
        }
        $out[] = $row;
    }
    echo json_encode(['success' => true, 'users' => $out, 'telegram_configured' => telegramConfigured(), 'bot_username' => telegramBotUsername()]);
    exit;
}

if ($action === 'add') {
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username must be 3-20 characters, letters, numbers and _ only.']);
        exit;
    }
    if (strlen($password) < 4) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 4 characters.']);
        exit;
    }
    $email = strtolower(trim((string)($input['email'] ?? '')));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    $users = loadUsers();
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($target)) {
            echo json_encode(['success' => false, 'message' => 'Username already exists.']);
            exit;
        }
    }
    // Users created by the admin are approved at once — the admin
    // already approved them by creating them.
    $tg = cleanTelegramUsername($input['telegram_username'] ?? '');
    $users[] = [
        'username' => $target,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'is_admin' => false,
        'approved' => true,
        'telegram_username' => $tg ?? '',
        'telegram_chat_id' => null,
    ];
    saveUsers($users);
    $file = authDataDir() . '/mikrotiks_' . $target . '.json';
    if (!file_exists($file)) file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
    // If the admin gave a Telegram username, create an OTP + deep link
    // so the user can link their Telegram with one tap (no approval
    // needed — they are already approved).
    $extra = [];
    if ($tg !== null && telegramConfigured()) {
        $rec = createTelegramOtp($target, $tg);
        $extra = ['otp' => $rec['otp'], 'telegram_link' => telegramDeepLink($rec['otp'])];
    }
    echo json_encode(array_merge(['success' => true, 'message' => "User $target added."], $extra));
    exit;
}

if ($action === 'resend_otp') {
    // Admin regenerates the OTP for a pending user (old one expired).
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username is required.']);
        exit;
    }
    if (!telegramConfigured()) {
        echo json_encode(['success' => false, 'message' => 'Telegram bot is not configured yet. See README-TELEGRAM.md.']);
        exit;
    }
    $u = getUser($target);
    if ($u === null) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    $tg = (string)($u['telegram_username'] ?? '');
    if ($tg === '') {
        echo json_encode(['success' => false, 'message' => 'This user has no Telegram username saved. Edit the user and add one first.']);
        exit;
    }
    $rec = createTelegramOtp(strtolower($target), $tg);
    echo json_encode(['success' => true, 'message' => "New OTP created for $target.",
        'otp' => $rec['otp'], 'telegram_link' => telegramDeepLink($rec['otp'])]);
    exit;
}

if ($action === 'approve') {
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username is required.']);
        exit;
    }
    $users = loadUsers();
    $found = false;
    foreach ($users as &$u) {
        if (strtolower($u['username']) === strtolower($target)) {
            $u['approved'] = true;
            $found = true;
            break;
        }
    }
    unset($u);
    if (!$found) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    saveUsers($users);
    echo json_encode(['success' => true, 'message' => "User $target approved. They can now login."]);
    exit;
}

if ($action === 'reject') {
    // Reject = delete a PENDING user only. Approved users use delete instead.
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username is required.']);
        exit;
    }
    if (strtolower($target) === strtolower($admin)) {
        echo json_encode(['success' => false, 'message' => 'Admin cannot delete himself.']);
        exit;
    }
    $users = loadUsers();
    $found = null;
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($target)) { $found = $u; break; }
    }
    if ($found === null) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    if (!isset($found['approved']) || !empty($found['approved'])) {
        echo json_encode(['success' => false, 'message' => 'Only pending users can be rejected. Use Delete for approved users.']);
        exit;
    }
    $users = array_values(array_filter($users, function ($u) use ($target) {
        return strtolower($u['username']) !== strtolower($target);
    }));
    saveUsers($users);
    $tokens = loadTokens();
    foreach ($tokens as $t => $info) {
        if (strtolower($info['username'] ?? '') === strtolower($target)) unset($tokens[$t]);
    }
    saveTokens($tokens);
    $file = authDataDir() . '/mikrotiks_' . $target . '.json';
    if (file_exists($file)) unlink($file);
    echo json_encode(['success' => true, 'message' => "User $target rejected and deleted."]);
    exit;
}

if ($action === 'set_password') {
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username is required.']);
        exit;
    }
    if (strlen($newPassword) < 4) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 4 characters.']);
        exit;
    }
    $users = loadUsers();
    $found = false;
    foreach ($users as &$u) {
        if (strtolower($u['username']) === strtolower($target)) {
            $u['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            $found = true;
            break;
        }
    }
    unset($u);
    if (!$found) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    saveUsers($users);
    echo json_encode(['success' => true, 'message' => "Password changed for $target."]);
    exit;
}

if ($action === 'edit') {
    // Edit a user: rename, change password and/or toggle admin.
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username is required.']);
        exit;
    }
    $users = loadUsers();
    $idx = -1;
    foreach ($users as $i => $u) {
        if (strtolower($u['username']) === strtolower($target)) { $idx = $i; break; }
    }
    if ($idx < 0) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    $old = $users[$idx]['username'];
    // New username (optional): must be valid and not taken by someone else.
    $newNameRaw = trim((string)($input['new_username'] ?? ''));
    $newName = $old;
    if ($newNameRaw !== '' && strtolower($newNameRaw) !== strtolower($old)) {
        $newName = cleanUsername($newNameRaw);
        if ($newName === null) {
            echo json_encode(['success' => false, 'message' => 'New username must be 3-20 characters, letters, numbers and _ only.']);
            exit;
        }
        foreach ($users as $u) {
            if (strtolower($u['username']) === strtolower($newName)) {
                echo json_encode(['success' => false, 'message' => 'Username already exists.']);
                exit;
            }
        }
    }
    $newPass = (string)($input['new_password'] ?? '');
    if ($newPass !== '' && strlen($newPass) < 4) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 4 characters.']);
        exit;
    }
    $newEmailRaw = strtolower(trim((string)($input['new_email'] ?? '')));
    $newEmail = $users[$idx]['email'] ?? '';
    if ($newEmailRaw !== '' && $newEmailRaw !== strtolower($newEmail)) {
        if (!filter_var($newEmailRaw, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
            exit;
        }
        $newEmail = $newEmailRaw;
    }
    $isAdmin = null;
    if (array_key_exists('is_admin', $input)) $isAdmin = !empty($input['is_admin']);
    // Telegram username (optional in edit): changing it clears the
    // linked chat_id, so the user must link their Telegram again.
    $newTg = null; $tgChanged = false;
    if (array_key_exists('telegram_username', $input)) {
        $rawTg = trim((string)$input['telegram_username']);
        if ($rawTg === '') { $newTg = ''; $tgChanged = true; }
        else {
            $newTg = cleanTelegramUsername($rawTg);
            if ($newTg === null) {
                echo json_encode(['success' => false, 'message' => 'Telegram username must be like @sajad_khan (letters, numbers, _ only).']);
                exit;
            }
            $tgChanged = $newTg !== (string)($users[$idx]['telegram_username'] ?? '');
        }
    }
    if ($isAdmin === false) {
        if (strtolower($old) === strtolower($admin)) {
            echo json_encode(['success' => false, 'message' => 'Admin cannot remove his own admin role.']);
            exit;
        }
        if (!empty($users[$idx]['is_admin'])) {
            $adminCount = 0;
            foreach ($users as $u) { if (!empty($u['is_admin'])) $adminCount++; }
            if ($adminCount <= 1) {
                echo json_encode(['success' => false, 'message' => 'Cannot remove the last admin.']);
                exit;
            }
        }
    }
    $changed = [];
    if ($newName !== $old) {
        $users[$idx]['username'] = $newName;
        $changed[] = 'renamed to ' . $newName;
    }
    if ($newPass !== '') {
        $users[$idx]['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
        $changed[] = 'password changed';
    }
    if ($newEmail !== ($users[$idx]['email'] ?? '')) {
        $users[$idx]['email'] = $newEmail;
        $changed[] = 'email updated';
    }
    if ($isAdmin !== null && (bool)$isAdmin !== (bool)!empty($users[$idx]['is_admin'])) {
        $users[$idx]['is_admin'] = $isAdmin;
        $changed[] = $isAdmin ? 'made admin' : 'admin removed';
    }
    if ($tgChanged) {
        $users[$idx]['telegram_username'] = $newTg;
        $users[$idx]['telegram_chat_id'] = null; // must link again
        $changed[] = $newTg === '' ? 'telegram removed' : 'telegram set to @' . $newTg . ' (needs re-link)';
    }
    if ($changed === []) {
        echo json_encode(['success' => false, 'message' => 'Nothing to change.']);
        exit;
    }
    saveUsers($users);
    if ($newName !== $old) {
        // Tokens: keep the user logged in under the new name.
        $tokens = loadTokens();
        $tokChanged = false;
        foreach ($tokens as $t => $info) {
            if (strtolower($info['username'] ?? '') === strtolower($old)) { $tokens[$t]['username'] = $newName; $tokChanged = true; }
        }
        if ($tokChanged) saveTokens($tokens);
        // Per-user files follow the new name.
        $dir = authDataDir();
        foreach (['mikrotiks_', 'sales_'] as $prefix) {
            $from = $dir . '/' . $prefix . $old . '.json';
            $to = $dir . '/' . $prefix . $newName . '.json';
            if (file_exists($from) && !file_exists($to)) rename($from, $to);
        }
        // Standalone reset apps pointing at this owner follow too.
        foreach (glob(dirname(__DIR__) . '/*/reset/config.php') as $cfgFile) {
            $cfg = (function ($f) { return include $f; })($cfgFile);
            if (!is_array($cfg)) continue;
            if (strtolower((string)($cfg['owner'] ?? '')) !== strtolower($old)) continue;
            $cfg['owner'] = $newName;
            file_put_contents($cfgFile, "<?php\n// Auto-generated for router \"" . addslashes((string)($cfg['name'] ?? '')) . "\" — regenerated when the router is re-added.\nreturn " . var_export($cfg, true) . ";\n");
        }
    }
    echo json_encode(['success' => true, 'message' => 'User ' . $old . ' updated: ' . implode(', ', $changed) . '.', 'username' => $newName]);
    exit;
}

if ($action === 'delete') {
    if ($target === null) {
        echo json_encode(['success' => false, 'message' => 'Username is required.']);
        exit;
    }
    if (strtolower($target) === strtolower($admin)) {
        echo json_encode(['success' => false, 'message' => 'Admin cannot delete himself.']);
        exit;
    }
    $users = loadUsers();
    $found = null;
    foreach ($users as $u) {
        if (strtolower($u['username']) === strtolower($target)) { $found = $u; break; }
    }
    if ($found === null) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }
    // Cannot delete the last admin.
    if (!empty($found['is_admin'])) {
        $adminCount = 0;
        foreach ($users as $u) { if (!empty($u['is_admin'])) $adminCount++; }
        if ($adminCount <= 1) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete the last admin.']);
            exit;
        }
    }
    $users = array_values(array_filter($users, function ($u) use ($target) {
        return strtolower($u['username']) !== strtolower($target);
    }));
    saveUsers($users);
    // Log the deleted user out everywhere: remove all their tokens.
    $tokens = loadTokens();
    foreach ($tokens as $t => $info) {
        if (strtolower($info['username'] ?? '') === strtolower($target)) unset($tokens[$t]);
    }
    saveTokens($tokens);
    // Delete their MikroTik list.
    $file = authDataDir() . '/mikrotiks_' . $target . '.json';
    if (file_exists($file)) unlink($file);
    echo json_encode(['success' => true, 'message' => "User $target deleted."]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action. Use list, add, approve, reject, resend_otp, set_password, edit or delete.']);
