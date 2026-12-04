<?php
// Password reset page: opened from the link emailed by forgot.php.
// GET ?token=... shows the form; POST JSON {token, password} sets the
// new password and burns the token.
require 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    $token = trim((string)($input['token'] ?? ''));
    $password = (string)($input['password'] ?? '');
    $tokens = loadResetTokens();
    $info = $tokens[$token] ?? null;
    if ($info === null || ($info['expires'] ?? 0) < time()) {
        echo json_encode(['success' => false, 'message' => 'This reset link is invalid or has expired. Please request a new one.']);
        exit;
    }
    if (strlen($password) < 4) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 4 characters.']);
        exit;
    }
    $users = loadUsers();
    $found = false;
    foreach ($users as &$u) {
        if (strtolower($u['username']) === strtolower($info['username'])) {
            $u['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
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
    unset($tokens[$token]);
    saveResetTokens($tokens);
    echo json_encode(['success' => true, 'message' => 'Password reset. You can now sign in.']);
    exit;
}

$token = trim((string)($_GET['token'] ?? ''));
$tokens = loadResetTokens();
$info = $tokens[$token] ?? null;
$valid = $info !== null && ($info['expires'] ?? 0) >= time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — MikroTik Control Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{margin:0;font-family:Inter,system-ui,Arial,Helvetica,sans-serif;color:#1e293b;font-size:14px}
.login-col{min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:24px 14px;background:linear-gradient(120deg,#6366f1,#8b5cf6,#ec4899,#f59e0b);background-size:300% 300%;animation:bgShift 16s ease infinite}
@keyframes bgShift{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
.brand{background:#fff;border-radius:14px;padding:10px 16px;margin-bottom:18px;box-shadow:0 14px 34px rgba(0,0,0,.25)}
.brand img{display:block;width:220px;max-width:70vw;height:auto}
#loginCard{max-width:395px;width:100%;background:rgba(255,255,255,.97);border:1px solid rgba(255,255,255,.7);border-radius:18px;padding:26px 22px 20px;box-shadow:0 20px 50px rgba(0,0,0,.28)}
#loginCard h2{margin:0 0 4px;font-size:20px}
#loginCard label{display:block;font-size:13px;font-weight:600;margin:0 0 6px}
#loginCard .field{margin-bottom:14px}
#loginCard .field input{width:100%;height:44px;border:1px solid #cbd5e1;border-radius:10px;padding:0 12px;font:inherit;font-size:14px;outline:none}
#loginCard .field input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.18)}
.btn-primary{width:100%;height:44px;border:0;border-radius:10px;background:linear-gradient(135deg,#ec4899,#8b5cf6 55%,#6366f1);color:#fff;font-weight:700;font-size:15px;box-shadow:0 8px 20px rgba(139,92,246,.4);cursor:pointer}
.sub{color:#64748b;font-size:13px}
a{color:#4f46e5}
</style>
</head>
<body>
<div class="login-col">
  <div class="brand"><img src="logo.png" alt="Future Networks Academy"></div>
  <div id="loginCard">
    <h2>Reset Password</h2>
    <?php if ($valid): ?>
    <p class="sub">Choose a new password for your account.</p>
    <form id="resetForm">
      <label>New Password</label>
      <div class="field"><input id="newPass" type="password" required></div>
      <label>Confirm Password</label>
      <div class="field"><input id="confirmPass" type="password" required></div>
      <button class="btn-primary" type="submit">Reset Password</button>
    </form>
    <?php else: ?>
    <p class="sub">This reset link is invalid or has expired. Please request a new one from the login page.</p>
    <?php endif; ?>
    <p class="sub" id="resetHint" style="text-align:center;margin:12px 0 0;color:#dc2626;font-size:13px"></p>
    <p style="text-align:center;margin-top:14px"><a href="index.php">Back to Sign In</a></p>
  </div>
</div>
<script>
const token=<?php echo json_encode($token); ?>;
const f=document.getElementById('resetForm');
if(f)f.onsubmit=async e=>{
  e.preventDefault();
  const p=document.getElementById('newPass').value;
  const c=document.getElementById('confirmPass').value;
  const h=document.getElementById('resetHint');
  if(p!==c){h.style.color='#dc2626';h.textContent='Passwords do not match.';return;}
  try{
    const r=await fetch('reset.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({token,password:p})});
    const d=await r.json();
    h.style.color=d.success?'#16a34a':'#dc2626';
    h.textContent=d.message||'';
  }catch(err){h.style.color='#dc2626';h.textContent='Could not reach the server. Please try again.';}
};
</script>
</body>
</html>
