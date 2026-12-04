<?php
// Forgot password: email a reset link to the address given at signup.
// The token is stored in data/reset_tokens.json and expires after 1 hour.
// The reply stays generic whether the account exists or not, so
// usernames cannot be probed. If mail() cannot send (no mail setup on
// the server), the admin can still reset the password from the Admin Panel.
require 'auth.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$username = cleanUsername($input['username'] ?? '');
if ($username === null) {
    echo json_encode(['success' => false, 'message' => 'Enter a valid username.']);
    exit;
}
$generic = 'If an account exists for that username, a password reset link was sent to its email.';
$user = getUser($username);
if ($user === null || empty($user['email'])) {
    echo json_encode(['success' => true, 'message' => $generic]);
    exit;
}
$tokens = loadResetTokens();
foreach ($tokens as $tk => $info) {
    if (($info['expires'] ?? 0) < time()) unset($tokens[$tk]);
}
$token = bin2hex(random_bytes(32));
$tokens[$token] = ['username' => $user['username'], 'expires' => time() + 3600];
saveResetTokens($tokens);
$host = $_SERVER['HTTP_HOST'] ?? '';
$base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/MT-API'), '/');
$link = 'https://' . $host . $base . '/reset.php?token=' . $token;
$subject = 'Reset your MikroTik Control Panel password';
$body = "Hello " . $user['username'] . ",\n\nUse the link below to reset your password. It works for 1 hour:\n" . $link . "\n\nIf you did not ask for this, just ignore this email.";
$sent = @mail($user['email'], $subject, $body, 'From: noreply@' . $host);
if ($sent) {
    echo json_encode(['success' => true, 'message' => $generic]);
} else {
    echo json_encode(['success' => false, 'message' => 'Could not send the reset email. Please contact the admin to reset your password.']);
}
