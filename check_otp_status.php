<?php
// OTP status check for verify_otp.php — polled every 3 seconds.
// GET ?user=<username>&secret=<verify_secret>
// Returns JSON {approved, telegram_linked, is_admin, auto_login_token}
// The auto-login token is returned ONCE, and only to a caller who
// knows the verify_secret given to the registering browser at
// signup. Knowing a username alone never returns a token — without
// the secret the user just sees approved=true and can log in
// normally with their password.
require 'telegram.php';
header('Content-Type: application/json');

$username = cleanUsername($_GET['user'] ?? '');
$secret = trim((string)($_GET['secret'] ?? ''));

if ($username === null) {
    echo json_encode(['approved' => false, 'telegram_linked' => false, 'is_admin' => false, 'auto_login_token' => null]);
    exit;
}

$st = telegramUserStatus($username);
$out = [
    'approved' => $st['approved'],
    'telegram_linked' => $st['telegram_linked'],
    'is_admin' => $st['is_admin'],
    'auto_login_token' => null,
];

// Hand out the one-time auto-login token only to the verifying browser.
if ($st['approved'] && $st['telegram_linked'] && $secret !== '') {
    $rec = getTelegramPending($username);
    if ($rec !== null && !empty($rec['linked']) && !empty($rec['auto_login_token'])
        && hash_equals((string)($rec['verify_secret'] ?? ''), $secret)) {
        $out['auto_login_token'] = $rec['auto_login_token'];
        // One-time use: consume the record so the token can never be
        // handed out a second time.
        deleteTelegramPending($username);
    }
}

echo json_encode($out);
