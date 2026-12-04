<?php
require 'auth.php';
require 'telegram.php';
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

$input = json_decode(file_get_contents('php://input'), true);
$username = cleanUsername($input['username'] ?? '');
$password = (string)($input['password'] ?? '');
$email = strtolower(trim((string)($input['email'] ?? '')));
$captcha = trim((string)($input['captcha'] ?? ''));
$telegramUsername = cleanTelegramUsername($input['telegram_username'] ?? '');

// Human check: the answer was stored in the session when the login
// page loaded (see the top of index.php).
if (!isset($_SESSION['mt_captcha'])) {
    echo json_encode(['success' => false, 'message' => 'Please reload the page and try again.']);
    exit;
}
if ($captcha === '' || (int)$captcha !== (int)$_SESSION['mt_captcha']) {
    echo json_encode(['success' => false, 'message' => 'Human check failed. Please try again.']);
    exit;
}
unset($_SESSION['mt_captcha']);

if ($username === null) {
    echo json_encode(['success' => false, 'message' => 'Username must be 3-20 characters, letters, numbers and _ only.']);
    exit;
}
if (strlen($password) < 4) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 4 characters.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Telegram username is mandatory: it is how the user verifies (OTP)
// and how they will get router alerts + the evening report. Without
// it there is no OTP and no way to reach them.
// If the bot is NOT configured yet (no token in config/telegram.php),
// registration falls back to the old behaviour below instead of
// demanding an OTP nobody can send.
if (telegramConfigured() && $telegramUsername === null) {
    echo json_encode(['success' => false, 'message' => 'Telegram username is required (e.g. @sajad_khan) — you will verify with an OTP on Telegram.']);
    exit;
}
if (!telegramConfigured()) $telegramUsername = $telegramUsername ?? '';

$users = loadUsers();
foreach ($users as $u) {
    if (strtolower($u['username']) === strtolower($username)) {
        echo json_encode(['success' => false, 'message' => 'Username already exists. Please choose another one.']);
        exit;
    }
}
// Admin rule: the FIRST user ever registered becomes admin automatically.
// Approval rule (bot configured): EVERY new user is Pending until they
// verify the Telegram OTP — the webhook auto-approves them, so the
// admin no longer has to approve new users by hand.
// Approval rule (bot NOT configured yet): old behaviour — the first
// user is approved at once, everyone after that is pending until the
// admin approves them in admin.php.
$isAdmin = empty($users);
$otpFlow = telegramConfigured();
$users[] = [
    'username' => $username,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'is_admin' => $isAdmin,
    'approved' => $otpFlow ? false : $isAdmin,
    'telegram_username' => $telegramUsername,
    'telegram_chat_id' => null,
];
saveUsers($users);

// Create an empty MikroTik list for this username if there is none yet.
$file = authDataDir() . '/mikrotiks_' . $username . '.json';
if (!file_exists($file)) {
    file_put_contents($file, json_encode([], JSON_PRETTY_PRINT));
}

if ($otpFlow) {
    // 6-digit OTP, valid 10 minutes. The verify page shows the deep
    // link https://t.me/<BOT>?start=<OTP> — opening it links the
    // user's Telegram chat_id and auto-approves the account.
    $rec = createTelegramOtp($username, (string)$telegramUsername);
    echo json_encode([
        'success' => true,
        'message' => 'Account created. Verify with the OTP on Telegram to activate it.',
        'is_admin' => $isAdmin,
        'approved' => false,
        'needs_otp' => true,
        'username' => $username,
        'verify_secret' => $rec['verify_secret'],
        'redirect' => 'verify_otp.php?user=' . urlencode($username),
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => $isAdmin ? 'Account created — you are the Admin. Please login.' : 'Your request has been submitted. Please wait for Approval by Admin',
    'is_admin' => $isAdmin,
    'approved' => $isAdmin
]);
