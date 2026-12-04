<?php
// Telegram helper for MT-API — no direct output. Include with require.
// Shared by register.php, verify_otp.php, check_otp_status.php,
// telegram_webhook.php, admin_users.php, cron_alerts.php and
// cron_evening_report.php.
//
// How it works (see README-TELEGRAM.md):
//   * One bot for the whole panel (Sami creates it in @BotFather).
//   * A new user registers with a mandatory Telegram username, gets a
//     6-digit OTP (10 min), opens https://t.me/<BOT>?start=<OTP>, the
//     bot's webhook (telegram_webhook.php) sees the OTP, links the
//     user's Telegram chat_id and auto-approves the account.
//   * A bot can NEVER message a user who has not pressed Start — that
//     is a Telegram rule, not a bug. The deep link is the 1-tap Start.
//   * Alerts / evening reports go only to the owner of each router:
//     user -> telegram_chat_id stored on their users.json record.
//
// Pending OTP records: data/telegram_pending.json
//   { username: { username, telegram_username, otp, verify_secret,
//                 expires_at, chat_id, otp_sent, linked,
//                 auto_login_token, auto_login_expires } }
// The verify_secret is given to the registering browser only. The
// auto-login token is created by the webhook at link time and is
// handed out ONCE by check_otp_status.php, only to a caller who
// knows the verify_secret — so knowing a username alone can never
// log anyone in.

require_once __DIR__ . '/auth.php';

function telegramConfig() {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    $cfg = ['bot_token' => '', 'bot_username' => ''];
    // Preferred location: config/telegram.php (returns an array).
    $file = __DIR__ . '/config/telegram.php';
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) $cfg = array_merge($cfg, $loaded);
    }
    // Fallback: telegram_config.php in the MT-API root, same format.
    if (empty($cfg['bot_token']) || strpos((string)$cfg['bot_token'], 'PASTE_') === 0) {
        $alt = __DIR__ . '/telegram_config.php';
        if (is_file($alt)) {
            $loaded = require $alt;
            if (is_array($loaded)) $cfg = array_merge($cfg, $loaded);
        }
    }
    $cfg['bot_token'] = trim((string)($cfg['bot_token'] ?? ''));
    $cfg['bot_username'] = ltrim(trim((string)($cfg['bot_username'] ?? '')), '@');
    return $cfg;
}

function telegramBotToken() { return telegramConfig()['bot_token']; }
function telegramBotUsername() { return telegramConfig()['bot_username']; }

// True only when Sami has filled in a real token + username.
function telegramConfigured() {
    $c = telegramConfig();
    if ($c['bot_token'] === '' || $c['bot_username'] === '') return false;
    if (strpos($c['bot_token'], 'PASTE_') === 0) return false;
    if (strpos($c['bot_username'], 'PASTE_') === 0) return false;
    return true;
}

function telegramDeepLink($otp) {
    // No link at all until Sami has configured a real bot username —
    // a link to the PASTE_ placeholder would be a dead link.
    if (!telegramConfigured()) return '';
    $u = telegramBotUsername();
    return 'https://t.me/' . $u . '?start=' . urlencode((string)$otp);
}

// Send a message via the Bot API. Returns true on success, false on
// failure (bad token, user blocked the bot, network error, ...).
// $chatId is an integer Telegram chat id — never a username.
function sendTelegram($chatId, $text) {
    $token = telegramBotToken();
    if ($token === '' || $chatId === '' || $chatId === null) return false;
    $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $payload = json_encode([
        'chat_id' => $chatId,
        'text' => (string)$text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true,
    ]);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        $out = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($out === false || $code !== 200) return false;
        $d = json_decode($out, true);
        return is_array($d) && !empty($d['ok']);
    }
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json\r\n",
        'content' => $payload,
        'timeout' => 10,
        'ignore_errors' => true,
    ]]);
    $out = @file_get_contents($url, false, $ctx);
    if ($out === false) return false;
    $d = json_decode($out, true);
    return is_array($d) && !empty($d['ok']);
}

// Telegram username: @sajad_khan -> sajad_khan. Returns cleaned name or null.
function cleanTelegramUsername($s) {
    $s = strtolower(ltrim(trim((string)($s ?? '')), '@'));
    if (!preg_match('/^[a-z0-9_]{5,32}$/', $s)) return null;
    return $s;
}

// --- Pending OTP store -------------------------------------------------------

function telegramPendingFile() { return authDataDir() . '/telegram_pending.json'; }

function loadTelegramPending() {
    $f = telegramPendingFile();
    if (!file_exists($f)) return [];
    $list = json_decode(file_get_contents($f), true);
    return is_array($list) ? $list : [];
}

function saveTelegramPending($list) {
    file_put_contents(telegramPendingFile(), json_encode($list, JSON_PRETTY_PRINT));
}

// Drop expired OTPs (older than their expires_at). Called on every read/write.
function pruneTelegramPending($list) {
    $now = time();
    foreach ($list as $k => $rec) {
        // Keep a linked record until its auto-login window expires, so
        // check_otp_status.php can still hand out its one-time token.
        $until = max((int)($rec['expires_at'] ?? 0), (int)($rec['auto_login_expires'] ?? 0));
        if ($until > 0 && $until < $now) unset($list[$k]);
    }
    return $list;
}

// Create (or replace) the OTP for a username. Returns the record.
function createTelegramOtp($username, $telegramUsername) {
    $list = pruneTelegramPending(loadTelegramPending());
    $rec = [
        'username' => $username,
        'telegram_username' => $telegramUsername,
        'otp' => (string)random_int(100000, 999999),
        'verify_secret' => bin2hex(random_bytes(16)),
        'expires_at' => time() + 600, // 10 minutes
        'chat_id' => null,
        'otp_sent' => false,
        'linked' => false,
        'auto_login_token' => null,
        'auto_login_expires' => 0,
    ];
    $list[$username] = $rec;
    saveTelegramPending($list);
    return $rec;
}

function getTelegramPending($username) {
    $list = pruneTelegramPending(loadTelegramPending());
    return $list[strtolower((string)$username)] ?? null;
}

function findPendingByOtp($otp) {
    $otp = (string)$otp;
    if (!preg_match('/^\d{6}$/', $otp)) return null;
    $list = pruneTelegramPending(loadTelegramPending());
    foreach ($list as $rec) {
        if ((string)($rec['otp'] ?? '') === $otp) return $rec;
    }
    return null;
}

function updateTelegramPending($username, $fields) {
    $list = pruneTelegramPending(loadTelegramPending());
    $key = strtolower((string)$username);
    if (!isset($list[$key])) return false;
    foreach ($fields as $k => $v) $list[$key][$k] = $v;
    saveTelegramPending($list);
    return true;
}

function deleteTelegramPending($username) {
    $list = loadTelegramPending();
    unset($list[strtolower((string)$username)]);
    saveTelegramPending($list);
}

// Link a user to a Telegram chat and auto-approve them. Creates a
// one-time auto-login token (valid 10 min) that check_otp_status.php
// hands to the verifying browser exactly once. Returns the record
// (with auto_login_token) or null if the user does not exist.
function linkTelegramUser($username, $chatId, $telegramUsernameFromBot = '') {
    $username = strtolower(trim((string)$username));
    $users = loadUsers();
    $found = false;
    foreach ($users as &$u) {
        if (strtolower($u['username']) === $username) {
            $u['approved'] = true;
            $u['telegram_chat_id'] = $chatId;
            if ($telegramUsernameFromBot !== '') $u['telegram_username'] = $telegramUsernameFromBot;
            $found = true;
            break;
        }
    }
    unset($u);
    if (!$found) return null;
    saveUsers($users);

    $token = bin2hex(random_bytes(32));
    $tokens = loadTokens();
    $tokens[$token] = ['username' => $username, 'created' => date('c')];
    saveTokens($tokens);

    $list = pruneTelegramPending(loadTelegramPending());
    if (isset($list[$username])) {
        $list[$username]['linked'] = true;
        $list[$username]['chat_id'] = $chatId;
        if ($telegramUsernameFromBot !== '') $list[$username]['telegram_username'] = $telegramUsernameFromBot;
        $list[$username]['otp'] = null; // one-time use — consumed
        $list[$username]['auto_login_token'] = $token;
        $list[$username]['auto_login_expires'] = time() + 600;
        $list[$username]['expires_at'] = time() + 600;
        saveTelegramPending($list);
        return $list[$username];
    }
    // No pending record (e.g. admin-created user linking later): keep the
    // token usable for a normal login anyway — it is already in tokens.json.
    return ['username' => $username, 'linked' => true, 'chat_id' => $chatId,
            'auto_login_token' => $token, 'verify_secret' => null];
}

// Per-user Telegram status, for the admin list and status checks.
function telegramUserStatus($username) {
    $u = getUser($username);
    if ($u === null) return ['approved' => false, 'telegram_linked' => false,
        'telegram_username' => '', 'telegram_chat_id' => null, 'is_admin' => false];
    return [
        'approved' => !isset($u['approved']) || !empty($u['approved']),
        'telegram_linked' => !empty($u['telegram_chat_id']),
        'telegram_username' => (string)($u['telegram_username'] ?? ''),
        'telegram_chat_id' => $u['telegram_chat_id'] ?? null,
        'is_admin' => !empty($u['is_admin']),
    ];
}
