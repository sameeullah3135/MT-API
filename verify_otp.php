<?php
// Verify OTP — the page a new user lands on after registering.
// Shows the Telegram deep link + OTP, polls check_otp_status.php
// every 3 seconds, and auto-logs the user in the moment the bot
// links + approves them (token mechanism is the same as login.php:
// a token in data/tokens.json, stored in localStorage by the JS).
// Manual fallback: if the user opened the bot by hand, sent their
// username and got the OTP on Telegram, they can type that OTP here.
// That only works after the bot has actually talked to them (the
// webhook saves their chat_id on the pending record) — typing the
// OTP shown on this page back into this page proves nothing, so it
// is deliberately NOT accepted on its own.
require 'telegram.php';

$username = cleanUsername($_GET['user'] ?? ($_POST['user'] ?? ''));
$isAjax = ($_GET['ajax'] ?? '') === '1' || (($_SERVER['CONTENT_TYPE'] ?? '') !== '' && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

// --- Manual OTP entry (AJAX POST JSON {otp, secret}) ---
if ($isAjax && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) $in = $_POST;
    $u = cleanUsername($in['user'] ?? $username);
    $otp = trim((string)($in['otp'] ?? ''));
    if ($u === null || !preg_match('/^\d{6}$/', $otp)) {
        echo json_encode(['success' => false, 'message' => 'Enter the 6-digit OTP.']);
        exit;
    }
    $rec = getTelegramPending($u);
    if ($rec === null || (string)($rec['otp'] ?? '') !== $otp) {
        echo json_encode(['success' => false, 'message' => 'Wrong or expired OTP. Please register again to get a new one.']);
        exit;
    }
    // The bot must have talked to this user first (it saves chat_id +
    // otp_sent on the pending record when the user sends their
    // username to the bot and gets the OTP on Telegram).
    if (empty($rec['otp_sent']) || empty($rec['chat_id'])) {
        echo json_encode(['success' => false, 'message' => 'Pehle Telegram par bot ko Start karo aur apna username bhejo — bot tumhe OTP bhejega, phir wo OTP yahan dalo. / First open the bot on Telegram, press Start and send your username — the bot will send you the OTP, then type it here.']);
        exit;
    }
    $linked = linkTelegramUser($u, $rec['chat_id'], (string)($rec['telegram_username'] ?? ''));
    if ($linked === null) {
        echo json_encode(['success' => false, 'message' => 'User not found. Please register again.']);
        exit;
    }
    $st = telegramUserStatus($u);
    $token = $linked['auto_login_token'] ?? null;
    deleteTelegramPending($u); // one-time token — already handed out here
    echo json_encode(['success' => true, 'message' => 'Verified! Logging you in…',
        'token' => $token, 'username' => $u, 'is_admin' => $st['is_admin']]);
    exit;
}

$rec = $username !== null ? getTelegramPending($username) : null;
$st = $username !== null ? telegramUserStatus($username) : null;
$botUser = telegramBotUsername();
$botLink = $rec !== null && !empty($rec['otp']) ? telegramDeepLink($rec['otp']) : '';
$alreadyLinked = $st !== null && $st['approved'] && $st['telegram_linked'];
$expired = $username !== null && $st !== null && $rec === null && !$alreadyLinked;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify OTP — MT-API</title>
<style>
body{margin:0;font-family:Inter,system-ui,Arial,sans-serif;background:linear-gradient(120deg,#6366f1,#8b5cf6,#ec4899,#f59e0b);background-size:300% 300%;animation:bg 16s ease infinite;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:16px}
@keyframes bg{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
.card{max-width:440px;width:100%;background:#fff;border-radius:18px;padding:26px 22px;box-shadow:0 20px 50px rgba(0,0,0,.28)}
h1{margin:0 0 6px;font-size:20px}.muted{color:#64748b;font-size:13px;line-height:1.6}
.otp{font-size:34px;font-weight:800;letter-spacing:.35em;text-align:center;background:#eef2ff;border-radius:12px;padding:12px;margin:14px 0}
.btn{display:block;width:100%;height:46px;border:0;border-radius:10px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;font-weight:700;font-size:15px;text-align:center;line-height:46px;text-decoration:none;margin:10px 0;cursor:pointer}
.btn.green{background:linear-gradient(135deg,#16a34a,#0d9488)}
input{width:100%;height:46px;border:1px solid #cbd5e1;border-radius:10px;padding:0 12px;font-size:18px;letter-spacing:.3em;text-align:center;box-sizing:border-box}
#status{font-weight:700;text-align:center;min-height:22px;margin-top:10px}
.ok{color:#16a34a}.err{color:#dc2626}
code{background:#eef2ff;border-radius:6px;padding:2px 6px}
</style>
</head>
<body>
<div class="card">
<?php if ($username === null): ?>
  <h1>Verify OTP</h1>
  <p class="muted">No username given. Please <a href="index.php">register again</a>.</p>
<?php elseif ($alreadyLinked): ?>
  <h1>✅ Already linked</h1>
  <p class="muted">Your account <b><?php echo htmlspecialchars($username); ?></b> is approved and linked to Telegram. You can log in now.</p>
  <a class="btn green" href="index.php">Go to Login</a>
<?php elseif ($expired): ?>
  <h1>⏰ OTP expired</h1>
  <p class="muted">Your OTP expired (10 minutes) or was already used. Please <a href="index.php">register again</a> to get a new OTP.</p>
<?php elseif ($rec !== null && !empty($rec['linked'])): ?>
  <h1>✅ Linked!</h1>
  <p class="muted">Telegram linked for <b><?php echo htmlspecialchars($username); ?></b>. Logging you in automatically…</p>
  <p id="status" class="ok">Waiting for auto-login…</p>
  <a class="btn green" href="index.php">Go to Login</a>
<?php elseif ($rec !== null): ?>
  <h1>🔐 Verify on Telegram</h1>
  <p class="muted">Account <b><?php echo htmlspecialchars($username); ?></b> created. Ab Telegram par verify karo — Verify on Telegram now:</p>
  <p class="muted">1. Neeche wala link kholo, bot khul jayega.<br>2. <b>Start</b> dabao — bas, account approve ho jayega.<br>3. Wapas is page par aao — login auto ho jayega.</p>
  <?php if ($botLink !== ''): ?>
    <a class="btn" href="<?php echo htmlspecialchars($botLink); ?>" target="_blank">📲 Open Telegram Bot</a>
    <p class="muted" style="text-align:center">Link: <code><?php echo htmlspecialchars($botLink); ?></code></p>
  <?php else: ?>
    <p class="err">⚠️ Telegram bot is not configured yet (see README-TELEGRAM.md). Ask the admin to set the bot token, then register again.</p>
  <?php endif; ?>
  <p class="muted" style="text-align:center">Your OTP code (agar link kaam na kare to bot ko ye code bhejo):</p>
  <div class="otp"><?php echo htmlspecialchars((string)$rec['otp']); ?></div>
  <p class="muted">Bot: <code>@<?php echo htmlspecialchars($botUser !== '' ? $botUser : 'not-configured'); ?></code> — valid 10 minutes.</p>
  <hr style="border:0;border-top:1px solid #e6e9f2;margin:16px 0">
  <p class="muted"><b>Manual OTP:</b> agar tumne bot ko khud khola, Start dabaya aur apna username bhej kar OTP Telegram par receive kiya hai, to wo OTP yahan dalo:</p>
  <form id="otpForm">
    <input id="otpInput" inputmode="numeric" maxlength="6" placeholder="6-digit OTP" autocomplete="off">
    <button class="btn green" type="submit" style="margin-top:10px">Verify OTP</button>
  </form>
  <p id="status"></p>
  <p class="muted" style="text-align:center"><a href="index.php">← Back to login</a></p>
<?php else: ?>
  <h1>Verify OTP</h1>
  <p class="muted">No pending OTP for this user. Please <a href="index.php">register again</a>.</p>
<?php endif; ?>
</div>
<script>
const USER = <?php echo json_encode($username); ?>;
const secret = sessionStorage.getItem('mt-verify-secret') || '';
const statusEl = document.getElementById('status');
function setStatus(t, ok) { if (statusEl) { statusEl.textContent = t; statusEl.className = ok ? 'ok' : 'err'; } }
function doLogin(token, isAdmin) {
  localStorage.setItem('mt-token', token);
  localStorage.setItem('mt-username', USER);
  localStorage.setItem('mt-is-admin', isAdmin ? '1' : '0');
  location.href = 'index.php';
}
// Poll every 3s: the moment the bot links + approves, auto-login.
async function poll() {
  if (!USER) return;
  try {
    const r = await fetch('check_otp_status.php?user=' + encodeURIComponent(USER) + '&secret=' + encodeURIComponent(secret));
    const d = await r.json();
    if (d.auto_login_token) { setStatus('✅ Verified! Logging you in…', true); doLogin(d.auto_login_token, d.is_admin); return; }
    if (d.approved && d.telegram_linked) { setStatus('✅ Verified! Please log in with your password.', true); }
  } catch (e) { /* next poll will retry */ }
  setTimeout(poll, 3000);
}
poll();
const form = document.getElementById('otpForm');
if (form) form.onsubmit = async e => {
  e.preventDefault();
  const otp = document.getElementById('otpInput').value.trim();
  setStatus('Verifying…', true);
  try {
    const r = await fetch('verify_otp.php?user=' + encodeURIComponent(USER) + '&ajax=1', {
      method: 'POST', headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({user: USER, otp: otp, secret: secret})
    });
    const d = await r.json();
    if (d.success && d.token) { setStatus(d.message, true); doLogin(d.token, d.is_admin); }
    else setStatus(d.message || 'Verification failed.', false);
  } catch (err) { setStatus('Could not reach the server. Please try again.', false); }
};
</script>
</body>
</html>
