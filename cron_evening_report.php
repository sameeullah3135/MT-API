<?php
// MT-API evening report cron — run ONCE a day at 23:59 Asia/Dubai:
//   59 23 * * * php /var/www/html/MT-API/cron_evening_report.php
// CLI ONLY. NOT 19:00 — 23:59, so the report covers the FULL day's
// sales, right up to the end of the day.
// For every user with a Telegram chat_id linked, sends ONE message
// per user (split into parts if it gets too long for Telegram),
// listing THEIR routers 1-by-1: Online/Offline, WAN1/WAN2 Up/Down,
// VPN Connected/Disconnected/Direct, online hotspot users, and
// today's sales (count + AED, 1 day = 1 AED when stored price is 0).
// Per-user isolation: a user only ever sees their own routers.
// A router whose API host is a cloud address (xxxx.sn.mynetname.net)
// still gets its VPN status checked separately, from the router's
// own L2TP client — the API host is only how we reach the router.
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "CLI only.\n";
    exit(1);
}

require __DIR__ . '/cron_router.php';

$today = date('Y-m-d'); // Asia/Dubai (set in cron_router.php)
$todayLabel = date('d/M/Y', strtotime($today));

function fmtWanState($map) {
    if (empty($map)) return '—';
    $parts = [];
    foreach ($map as $name => $running) {
        $parts[] = $name . ': ' . ($running === null ? '?' : ($running ? 'Up' : 'Down'));
    }
    return implode(', ', $parts);
}

$usersSent = 0;
foreach (loadUsers() as $user) {
    $username = $user['username'];
    if (!isApprovedUsername($username)) continue;
    $chatId = $user['telegram_chat_id'] ?? null;
    if (empty($chatId)) continue;
    $routers = loadMikrotiks($username);
    if (empty($routers)) {
        echo "$username: no routers, skipped.\n";
        continue;
    }

    $lines = [];
    $totalCount = 0; $totalAed = 0.0; $problems = 0;
    $i = 0;
    foreach ($routers as $router) {
        $i++;
        $routerKey = strtolower($username) . ':' . (string)$router['identity'];
        $check = tgRouterCheck($router);
        $via = (strpos((string)$router['host'], 'sn.mynetname.net') !== false || filter_var($router['host'], FILTER_VALIDATE_IP) === false)
            ? 'Cloud' : 'VPN/Direct';
        if (!$check['online']) {
            $problems++;
            $lines[] = "$i. <b>" . htmlspecialchars($router['name']) . "</b> — ❌ Offline\n"
                . "   Via: $via | WAN: — | VPN: —\n"
                . "   Online users: — | Today sale: 0 vouchers, 0 AED";
            continue;
        }
        // Sales + online users need a live client.
        $client = tgConnectRouter($router);
        $onlineUsers = $client !== null ? tgOnlineUsers($client) : null;
        $sales = tgTodaySales($client, $username, $routerKey, $today);
        $totalCount += $sales['count'];
        $totalAed += $sales['total'];

        $wanTxt = fmtWanState($check['wan']);
        $wan2Txt = !empty($check['wan2']) ? ' | WAN2: ' . fmtWanState($check['wan2']) : '';
        $vpnState = $check['vpn']['state'];
        $vpnTxt = $vpnState === 'connected' ? '✅ Connected'
            : ($vpnState === 'disconnected' ? '❌ Disconnected' : 'Direct (no VPN client)');
        $hasProblem = false;
        foreach (array_merge($check['wan'], $check['wan2']) as $running) {
            if ($running === false) $hasProblem = true;
        }
        if ($vpnState === 'disconnected') $hasProblem = true;
        if ($hasProblem) $problems++;

        $lines[] = "$i. <b>" . htmlspecialchars($router['name']) . "</b> — ✅ Online\n"
            . "   Via: $via | WAN1: $wanTxt$wan2Txt | VPN: $vpnTxt\n"
            . "   Online users: " . ($onlineUsers === null ? '—' : $onlineUsers)
            . " | Today sale: " . $sales['count'] . " voucher(s), " . number_format($sales['total'], 0) . " AED";
    }

    $header = "📊 <b>Evening Report — " . htmlspecialchars($username) . " — $todayLabel</b>\n"
        . "Full day up to 11:59 PM (Dubai)\n\n";
    $footer = "\n——————————\n"
        . "Total today: <b>$totalCount voucher(s), " . number_format($totalAed, 0) . " AED</b>\n"
        . ($problems > 0
            ? "⚠️ <b>$problems router(s) have a problem</b> — check WAN / VPN above."
            : "✅ Sab kuch theek chal raha hai — no problems.");

    // Telegram messages cap at 4096 chars — split by router lines.
    $chunks = [''];
    foreach ($lines as $line) {
        if (strlen($chunks[count($chunks) - 1] . $line) > 3200) $chunks[] = '';
        $chunks[count($chunks) - 1] .= $line . "\n\n";
    }
    $okAll = true;
    foreach ($chunks as $idx => $body) {
        $text = ($idx === 0 ? $header : "📊 <b>Evening Report — " . htmlspecialchars($username) . " (continued)</b>\n\n")
            . rtrim($body)
            . ($idx === count($chunks) - 1 ? $footer : '');
        if (!sendTelegram($chatId, $text)) $okAll = false;
    }
    echo "$username: report sent (" . count($routers) . " router(s), $totalCount sale(s), " . number_format($totalAed, 0) . " AED, $problems problem(s)) " . ($okAll ? 'OK' : 'SEND FAILED') . "\n";
    if ($okAll) $usersSent++;
}
echo "Done: $usersSent user(s) got the evening report for $today.\n";
