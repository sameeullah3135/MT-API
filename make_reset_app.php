<?php
// make_reset_app.php — auto-create a standalone Voucher Reset Terminal
// for a MikroTik the moment it is added (MT-API or Reset-App).
//
// Creates /var/www/html/<slug>/reset/ :
//   index.php  — public terminal: enter voucher, press Reset (camp fixed)
//   reset.php  — backend: the same 5 steps as reset_mac.php
//   config.php — owner + identity + data/vendor paths (NO secrets: the
//                router password is read from the shared data file at
//                reset time, so password changes apply automatically and
//                deleting the router disables its reset app).
//   logo.png   — FNA logo, copied from this backend.
//
// One-time server setup: the web server user must be able to write
// /var/www/html, otherwise the folder cannot be created:
//   sudo chown www-data:www-data /var/www/html
// If creation fails, the router add still succeeds — the error is
// returned so the UI can show it.

function resetAppSlug($name) {
    $slug = strtolower(trim((string)$name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    if ($slug === '') $slug = 'camp';
    return substr($slug, 0, 32);
}

function makeResetApp($owner, $identity, $name, $dataDir, $vendorAutoload) {
    $webRoot = dirname(__DIR__); // parent of MT-API / Reset-App = /var/www/html
    $slug = resetAppSlug($name);
    $dir = $webRoot . '/' . $slug . '/reset';
    // Slug collision: same name used by another router → slug-identity.
    if (is_dir($dir)) {
        $cfgFile = $dir . '/config.php';
        $existing = is_file($cfgFile) ? (function ($f) { return include $f; })($cfgFile) : null;
        if (!is_array($existing) || (string)($existing['identity'] ?? '') !== (string)$identity) {
            $slug = $slug . '-' . $identity;
            $dir = $webRoot . '/' . $slug . '/reset';
        }
    }
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => 'cannot create ' . $dir . ' — is /var/www/html writable by the web server? Run: sudo chown www-data:www-data /var/www/html'];
    }

    $host = $_SERVER['HTTP_HOST'] ?? '';
    $url = $host !== '' ? 'https://' . $host . '/' . $slug . '/reset/' : '/' . $slug . '/reset/';

    // config.php — no secrets, only where to find the router record.
    $cfg = [
        'owner' => $owner,
        'identity' => (string)$identity,
        'name' => $name,
        'data_dir' => $dataDir,
        'vendor_autoload' => $vendorAutoload,
    ];
    file_put_contents($dir . '/config.php', "<?php\n// Auto-generated for router \"" . addslashes($name) . "\" — regenerated when the router is re-added.\nreturn " . var_export($cfg, true) . ";\n");
    file_put_contents($dir . '/reset.php', resetAppBackendTemplate());
    file_put_contents($dir . '/index.php', str_replace('%%NAME%%', htmlspecialchars($name, ENT_QUOTES, 'UTF-8'), resetAppPageTemplate()));
    $logo = __DIR__ . '/logo.png';
    if (is_file($logo)) @copy($logo, $dir . '/logo.png');
    @chmod($dir . '/config.php', 0644);
    @chmod($dir . '/reset.php', 0644);
    @chmod($dir . '/index.php', 0644);
    return ['ok' => true, 'url' => $url, 'slug' => $slug];
}

function resetAppBackendTemplate() {
    return <<<'PHP'
<?php
// Auto-generated reset backend for one MikroTik (see config.php).
// Public terminal — same 5 steps as reset_mac.php: find the voucher,
// reset its MAC, kick its active session, clear its cookie, reset counters.
$cfg = require __DIR__ . '/config.php';
require $cfg['vendor_autoload'];
use RouterOS\Client;
use RouterOS\Query;
header('Content-Type: application/json');
$input = json_decode(file_get_contents('php://input'), true);
$voucher = trim((string)($input['voucher'] ?? ''));
if ($voucher === '' || !preg_match('/^[A-Za-z0-9._\-]{1,64}$/', $voucher)) {
    echo json_encode(['success' => false, 'message' => 'Enter a valid voucher number.']);
    exit;
}
$file = rtrim($cfg['data_dir'], '/') . '/mikrotiks_' . $cfg['owner'] . '.json';
$list = is_file($file) ? json_decode(file_get_contents($file), true) : [];
$found = null;
foreach ((array)$list as $m) {
    if ((string)($m['identity'] ?? '') === (string)$cfg['identity']) { $found = $m; break; }
}
if (!$found) {
    echo json_encode(['success' => false, 'message' => 'Router not found — it may have been removed.']);
    exit;
}
try {
    $client = new Client([
        'host' => $found['host'],
        'user' => $found['user'],
        'pass' => $found['pass'],
        'port' => intval($found['port'] ?? 8728),
    ]);
    $users = $client->query(new Query('/ip/hotspot/user/print'))->read();
    $user = null;
    foreach ($users as $u) { if (($u['name'] ?? '') === $voucher) { $user = $u; break; } }
    if (!$user) {
        echo json_encode(['success' => false, 'message' => "Voucher: $voucher not found"]);
        exit;
    }
    $q = new Query('/ip/hotspot/user/set');
    $q->equal('.id', $user['.id']);
    $q->equal('mac-address', '00:00:00:00:00:00');
    $client->query($q)->read();
    foreach ($client->query(new Query('/ip/hotspot/active/print'))->read() as $a) {
        if (($a['user'] ?? '') === $voucher) {
            $q = new Query('/ip/hotspot/active/remove');
            $q->equal('.id', $a['.id']);
            $client->query($q)->read();
            break;
        }
    }
    foreach ($client->query(new Query('/ip/hotspot/cookie/print'))->read() as $c) {
        if (($c['user'] ?? '') === $voucher) {
            $q = new Query('/ip/hotspot/cookie/remove');
            $q->equal('.id', $c['.id']);
            $client->query($q)->read();
            break;
        }
    }
    $q = new Query('/ip/hotspot/user/reset-counters');
    $q->equal('.id', $user['.id']);
    $client->query($q)->read();
    echo json_encode(['success' => true, 'message' => "Voucher: $voucher Reset Success!"]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
PHP;
}

function resetAppPageTemplate() {
    return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Voucher Reset Terminal — %%NAME%%</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}html,body{margin:0;padding:0}
  body{font-family:'Inter',system-ui,-apple-system,'Segoe UI',Arial,sans-serif;min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:20px 16px;color:#fff;background:linear-gradient(135deg,#22c1c3 0%,#fdbb2d 100%);background-size:200% 200%;animation:bgMove 14s ease infinite;overflow-x:hidden}
  @keyframes bgMove{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
  body::before{content:"";position:fixed;inset:0;pointer-events:none;background:radial-gradient(600px 300px at 15% 10%,rgba(255,255,255,.22),transparent 60%),radial-gradient(500px 300px at 85% 90%,rgba(0,0,0,.18),transparent 60%)}
  .container{position:relative;width:100%;max-width:430px;padding:28px 24px 22px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.22);border-radius:24px;box-shadow:0 20px 50px rgba(0,0,0,.25);text-align:center}
  .logo-wrap{width:220px;margin:0 auto 12px}.logo{width:100%;height:auto;border-radius:12px;background:#fff;padding:6px}
  h1{font-size:24px;margin:0 0 6px}.subtitle{color:rgba(255,255,255,.78);font-size:14px;margin:0 0 18px}
  .camp{display:inline-block;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.3);border-radius:99px;padding:6px 14px;font-weight:700;margin-bottom:18px}
  form{display:flex;flex-direction:column;gap:16px;text-align:left}
  label{font-size:13px;font-weight:600}
  input{width:100%;min-height:52px;padding:12px 14px;font-size:16px;color:#fff;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.28);border-radius:14px;outline:none}
  input::placeholder{color:rgba(255,255,255,.6)}input:focus{border-color:#fff}
  button{min-height:52px;font-size:16px;font-weight:700;color:#fff;background:linear-gradient(135deg,#007bff,#00bfff);border:0;border-radius:14px;cursor:pointer;box-shadow:0 8px 20px rgba(0,123,255,.35)}
  button:hover{transform:translateY(-2px)}button:disabled{opacity:.75;cursor:not-allowed}
  #result{margin-top:14px;font-size:14px;font-weight:600;min-height:20px}
  #result.ok{color:#d1fae5}#result.err{color:#fecaca}
  .foot{margin-top:18px;font-size:12px;color:rgba(255,255,255,.65)}
</style>
</head>
<body>
<div class="container">
  <div class="logo-wrap"><img src="logo.png" alt="LOGO" class="logo"></div>
  <h1>Voucher Reset Terminal</h1>
  <p class="subtitle">Reset a hotspot voucher in seconds — no need to call support.</p>
  <div class="camp">Camp: %%NAME%%</div>
  <form id="resetForm" autocomplete="off">
    <div><label for="voucher">Voucher Number:</label><input id="voucher" placeholder="Enter voucher number" required autocapitalize="off"></div>
    <button type="submit" id="resetBtn">Reset Voucher</button>
  </form>
  <div id="result"></div>
  <div class="foot">© 2023 FUTURENETWORKS. All rights reserved.</div>
</div>
<script>
document.getElementById('resetForm').addEventListener('submit',async e=>{
  e.preventDefault();
  const v=document.getElementById('voucher').value.trim();
  const btn=document.getElementById('resetBtn'), res=document.getElementById('result');
  if(!v){res.textContent='Enter a voucher number.';res.className='err';return;}
  btn.disabled=true;btn.textContent='Resetting…';res.textContent='';
  try{
    const r=await fetch('reset.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({voucher:v})});
    const d=await r.json();
    res.textContent=d.message||'Done.';res.className=d.success?'ok':'err';
  }catch(err){res.textContent='Error: could not reach the server.';res.className='err';}
  btn.disabled=false;btn.textContent='Reset Voucher';
});
</script>
</body>
</html>
HTML;
}
