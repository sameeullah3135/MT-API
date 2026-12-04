<?php
// Telegram webhook for MT-API — receives updates from Telegram.
// Set it once (see README-TELEGRAM.md):
//   https://api.telegram.org/bot<TOKEN>/setWebhook?url=https://dubai143.mywire.org/MT-API/telegram_webhook.php
//
// What it handles:
//   * /start <6-digit OTP>  — deep link from verify_otp.php. Links the
//     user's Telegram chat_id, auto-approves the account, replies ✅.
//   * A plain 6-digit OTP sent to the bot — same as above.
//   * A plain MT-API username sent to the bot — the bot replies with
//     that user's OTP (so the user can type it on the verify page).
//     The chat_id is saved on the pending record, which is what makes
//     the manual OTP entry on verify_otp.php work.
//   * /start with no code — asks the user for their OTP or username.
//   * Anything else — short help text.
// Always returns HTTP 200 quickly, even on bad input, so Telegram
// does not keep retrying the update.
// Security: an OTP is 6 digits, valid 10 minutes, one-time use. A
// wrong/expired OTP only gets an error reply — nothing is linked.
require 'telegram.php';

http_response_code(200);
header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$update = json_decode($raw, true);
if (!is_array($update) || !isset($update['message'])) {
    echo json_encode(['ok' => true]);
    exit;
}

$msg = $update['message'];
$chatId = $msg['chat']['id'] ?? null;
$text = trim((string)($msg['text'] ?? ''));
$fromUsername = strtolower(trim((string)($msg['from']['username'] ?? '')));

if ($chatId === null || $text === '') {
    echo json_encode(['ok' => true]);
    exit;
}

function tgReply($chatId, $text) {
    sendTelegram($chatId, $text);
}

// Extract a 6-digit OTP from "/start 482913", "/start482913" or "482913".
function extractOtp($text) {
    if (preg_match('/^\/start\s*(\d{6})\s*$/', $text, $m)) return $m[1];
    if (preg_match('/^\/start(\d{6})$/', $text, $m)) return $m[1];
    if (preg_match('/^\d{6}$/', $text)) return $text;
    return null;
}

$otp = extractOtp($text);

if ($otp !== null) {
    $rec = findPendingByOtp($otp);
    if ($rec === null) {
        tgReply($chatId, "❌ Wrong or expired OTP.\n\nPlease register again on MT-API to get a new OTP (valid 10 minutes).");
        echo json_encode(['ok' => true]);
        exit;
    }
    $linked = linkTelegramUser($rec['username'], $chatId, $fromUsername);
    if ($linked === null) {
        tgReply($chatId, "❌ That MT-API user no longer exists. Please register again.");
        echo json_encode(['ok' => true]);
        exit;
    }
    tgReply($chatId, "✅ Linked!\n\n<b>" . htmlspecialchars($rec['username']) . "</b>, your MT-API account is approved and linked to this Telegram chat.\n\nYou will now get alerts for YOUR routers only, and the evening report at 11:59 PM.\n\nGo back to the MT-API page — you will be logged in automatically.");
    echo json_encode(['ok' => true]);
    exit;
}

// "/start" with no code, or "/help".
if ($text === '/start' || $text === '/help') {
    tgReply($chatId, "👋 Welcome to MT-API!\n\nTo link your account:\n1. Register on MT-API with your Telegram username.\n2. Open the link it shows you, or send me the 6-digit OTP here.\n\nAgar aap ne OTP nahi liya, pehle MT-API par register karein.");
    echo json_encode(['ok' => true]);
    exit;
}

// A plain MT-API username: the user opened the bot by hand and wants
// their OTP. Save the chat_id on the pending record and send the OTP
// back — this is what makes manual OTP entry on verify_otp.php work.
$maybeUser = cleanUsername($text);
if ($maybeUser !== null) {
    $rec = getTelegramPending($maybeUser);
    if ($rec === null) {
        tgReply($chatId, "❌ No pending registration for <b>" . htmlspecialchars($maybeUser) . "</b>.\n\nPlease register on MT-API first, then come back here.");
        echo json_encode(['ok' => true]);
        exit;
    }
    updateTelegramPending($maybeUser, [
        'chat_id' => $chatId,
        'telegram_username' => $fromUsername !== '' ? $fromUsername : ($rec['telegram_username'] ?? ''),
        'otp_sent' => true,
    ]);
    tgReply($chatId, "🔐 Your MT-API OTP is: <b>" . htmlspecialchars((string)$rec['otp']) . "</b>\n\nType this OTP on the MT-API verify page. It is valid for 10 minutes.\n\nYa phir is link ko kholo: " . htmlspecialchars(telegramDeepLink($rec['otp'])));
    echo json_encode(['ok' => true]);
    exit;
}

tgReply($chatId, "❓ I did not understand that.\n\nSend me your 6-digit OTP, or your MT-API username, to link your account.");
echo json_encode(['ok' => true]);
