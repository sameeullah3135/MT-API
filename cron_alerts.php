<?php
// MT-API alerts cron — run every 5 minutes:
//   */5 * * * * php /var/www/html/MT-API/cron_alerts.php
// CLI ONLY. Loops every user who has a Telegram chat_id linked, checks
// each of THEIR routers only (per-user isolation — Sajad only ever
// gets alerts for Sajad's routers), and sends a Telegram alert ONLY
// when a state CHANGES (online->offline, WAN down/up, VPN down/up).
// First run for a router only stores the baseline state and sends
// nothing, so enabling this does not spam 30 "offline" alerts at once.
// State lives in data/alert_state.json (never in users/routers files).
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "CLI only.\n";
    exit(1);
}

require __DIR__ . '/cron_router.php';

// One instance at a time — a slow router must not stack up runs.
$lockFp = fopen(__DIR__ . '/data/alerts.lock', 'c');
if ($lockFp === false || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "Another alerts run is already in progress.\n";
    exit(0);
}

$stateFile = __DIR__ . '/data/alert_state.json';
$state = [];
if (is_file($stateFile)) $state = json_decode(file_get_contents($stateFile), true) ?: [];

function stateKey($owner, $router) {
    return strtolower($owner) . ':' . (string)$router['identity'];
}

$checked = 0; $alerts = 0; $seenKeys = [];
foreach (loadUsers() as $user) {
    $username = $user['username'];
    // Pending users get no alerts (missing "approved" = old record = approved).
    if (!isApprovedUsername($username)) continue;
    $chatId = $user['telegram_chat_id'] ?? null;
    if (empty($chatId)) continue; // no Telegram linked — nothing to send to
    $routers = loadMikrotiks($username);
    foreach ($routers as $router) {
        $key = stateKey($username, $router);
        $seenKeys[$key] = true;
        $checked++;
        $check = tgRouterCheck($router);
        $new = [
            'online' => $check['online'],
            'wan' => $check['wan'],
            'wan2' => $check['wan2'],
            'vpn' => $check['vpn']['state'],
        ];
        $old = $state[$key] ?? null;
        $state[$key] = $new;
        if ($old === null) {
            // Baseline run for this router — store state, send nothing.
            echo "$key: baseline stored (online=" . ($new['online'] ? 'yes' : 'no') . ")\n";
            continue;
        }
        $changes = [];
        if ($new['online'] !== $old['online']) {
            $changes[] = $new['online']
                ? "✅ <b>" . htmlspecialchars($router['name']) . "</b> is back ONLINE"
                : "❌ <b>" . htmlspecialchars($router['name']) . "</b> is OFFLINE";
        }
        if ($new['online']) {
            foreach (['wan' => 'WAN', 'wan2' => 'WAN2'] as $field => $label) {
                foreach ($new[$field] as $ifName => $running) {
                    $was = $old[$field][$ifName] ?? null;
                    if ($running !== null && $was !== null && $running !== $was) {
                        $changes[] = $running
                            ? "✅ $label (<b>" . htmlspecialchars($ifName) . "</b>) is UP on <b>" . htmlspecialchars($router['name']) . "</b>"
                            : "⚠️ $label (<b>" . htmlspecialchars($ifName) . "</b>) is DOWN on <b>" . htmlspecialchars($router['name']) . "</b>";
                    }
                }
            }
            if ($new['vpn'] !== ($old['vpn'] ?? 'none') && $new['vpn'] !== 'none' && ($old['vpn'] ?? 'none') !== 'none') {
                $changes[] = $new['vpn'] === 'connected'
                    ? "✅ VPN is back CONNECTED on <b>" . htmlspecialchars($router['name']) . "</b>"
                    : "⚠️ VPN is DISCONNECTED on <b>" . htmlspecialchars($router['name']) . "</b>";
            }
        }
        foreach ($changes as $line) {
            $ok = sendTelegram($chatId, $line . "\nTime: " . date('d M Y H:i') . " (Dubai)\nRouter: " . htmlspecialchars($router['name']) . " (" . htmlspecialchars((string)$router['host']) . ")");
            echo "$key: alert " . ($ok ? 'sent' : 'FAILED') . ": $line\n";
            if ($ok) $alerts++;
        }
    }
}

// Prune state for routers that no longer exist.
foreach (array_keys($state) as $k) {
    if (!isset($seenKeys[$k])) unset($state[$k]);
}
file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT));
flock($lockFp, LOCK_UN);
fclose($lockFp);
echo "Done: $checked router(s) checked, $alerts alert(s) sent.\n";
