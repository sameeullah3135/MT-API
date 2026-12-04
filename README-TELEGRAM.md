# MT-API — Telegram OTP, Alerts & Evening Report

One bot for the whole panel. Every user links their own Telegram to
their MT-API account, and then only gets alerts / reports for **their
own** routers (Sajad only ever sees Sajad's routers — same rule as
the panel itself).

## 1. Create the bot (Sami, 1 time)

1. Telegram → search `@BotFather` → `/newbot`
2. Name it, e.g. **Future Networks Bot** — BotFather gives you a token
   (a long string starting with digits, a colon, then letters/digits).
   Keep it secret — never paste it in a chat, screenshot or GitHub.
3. Copy the bot username too, e.g. `FutureNetworksBot` (without `@`)

## 2. Fill in the config

Edit `config/telegram.php` and paste both values:

```php
'bot_token' => 'PASTE_YOUR_BOT_TOKEN_HERE',
'bot_username' => 'FutureNetworksBot',
```

No real token is in this repo — those are placeholders. Until both are
filled in, the OTP system stays OFF and registration keeps the old
behaviour (first user = admin, later users wait for admin approval).
Nothing else breaks.

## 3. Set the webhook (1 time)

Telegram must know where to send bot messages. Run this once in a
browser (replace `<TOKEN>` with your real token):

```
https://api.telegram.org/bot<TOKEN>/setWebhook?url=https://dubai143.mywire.org/MT-API/telegram_webhook.php
```

It should reply `{"ok":true,...}`. The webhook file is
`telegram_webhook.php` — it receives `/start <OTP>` and plain OTPs,
links the user's Telegram chat_id, and auto-approves the account.

## 4. Crons (on the dubai143 VM)

```bash
# Alerts — every 5 minutes, only on state CHANGE
*/5 * * * * php /var/www/html/MT-API/cron_alerts.php

# Evening report — ONCE a day at 23:59 Asia/Dubai (NOT 19:00),
# so it covers the FULL day's sales up to 11:59 PM
59 23 * * * php /var/www/html/MT-API/cron_evening_report.php
```

Add with `crontab -e` (as the web user / root — whichever owns
`/var/www/html/MT-API`). The scripts are CLI-only; opening them in a
browser returns "CLI only."

## 5. How a new user registers (OTP replaces admin approval)

1. User opens MT-API → **Create Account** → fills username, password,
   email, **Telegram Username (mandatory, e.g. `@sajad_khan`)**, human check.
2. Account is created as **Pending**. The page redirects to
   `verify_otp.php`, which shows:
   - a deep link `https://t.me/<BOT>?start=<6-digit OTP>`
   - the OTP code itself (valid **10 minutes**)
3. User opens the link, presses **Start** in Telegram. The webhook
   links their chat_id and **auto-approves** the account.
4. The verify page polls every 3 seconds and **auto-logs them in**
   when approval lands — no password re-type.
5. Fallback (link doesn't work): user opens the bot, presses Start,
   sends their MT-API username — the bot replies with the OTP on
   Telegram, and the user types that OTP on the verify page.

Admin approval is now only a fallback: existing pending users can
still be approved/rejected in Admin Panel, and the admin can
regenerate an expired OTP there (**New OTP** button, which shows the
OTP + link to send to the user on WhatsApp).

## 6. What the alerts + report check

Per router, via the RouterOS API with the stored host/port/user/pass:

- **Online / Offline** — can the API connect (timeout 5s)?
- **WAN1 / WAN2** — the `wan_if` / `wan2_if` saved with the router
  (default `ether1`): `running` Up or Down.
- **VPN** — the router's own outgoing L2TP/PPTP/PPPoE client
  (`/interface/l2tp-client/print` etc.): Connected / Disconnected.
  If a router has no VPN client configured, it reports **Direct**
  and never triggers a VPN alert.
- **Evening report only:** online hotspot users
  (`/ip/hotspot/active/print` count) and today's sales — used
  vouchers from the router's Mikhmon sale scripts plus the MT-API
  sales log, priced **1 day = 1 AED** when the stored price is 0
  (same rule as the Sale Report in `api.php`).

**Alerts** (`cron_alerts.php`) send a message **only when a state
changes** (online→offline, WAN down/up, VPN down/up). The first run
for a router only stores the baseline state and sends nothing, so
turning this on does not spam 30 alerts at once. State is kept in
`data/alert_state.json`.

**Evening report** (`cron_evening_report.php`, 23:59) sends one
message per user, routers listed 1-by-1, with a total (vouchers +
AED) and a problems count at the end.

## 7. Two things that confuse everyone — read this

**A bot cannot DM a user who never pressed Start.** That is a
Telegram rule, not a bug. The user MUST open the bot and press Start
once (the deep link is 1 tap). After that, the bot can message them
any time — even if their browser / MT-API is closed, even if the
phone is locked. Alerts come from the server cron, not from the
browser.

**Cloud routers: API host ≠ VPN status.** Some routers have VPN to
VPN-2, but their API host in MT-API is a cloud address
(`xxxx.sn.mynetname.net`), not `11.11.11.x`. That is fine — the API
host is only *how MT-API reaches the router*. VPN status is checked
separately, from the router's own L2TP client, so a cloud-host
router can still report `VPN: Connected`. For security, a cloud
router's API should still be restricted to the MT-API server's IP
(`/ip service set api address=<server IP>/32`).

## Files

| File | What it does |
|---|---|
| `config/telegram.php` | Bot token + username — **Sami fills this in** |
| `telegram.php` | `sendTelegram()`, OTP store, link/approve logic |
| `telegram_webhook.php` | Telegram → MT-API: `/start <OTP>`, OTP, username |
| `register.php` | Mandatory Telegram field, creates Pending + OTP |
| `verify_otp.php` | Deep link + OTP page, polls, auto-login |
| `check_otp_status.php` | Poll endpoint (returns the one-time login token only to the verifying browser) |
| `admin_users.php` | Telegram fields in list/add/edit, OTP for pending users, `resend_otp` |
| `admin.php` / `index.php` | Telegram field in Add User / Register, Linked ✅/❌ badges |
| `cron_router.php` | Shared RouterOS check + today's-sales logic for the crons |
| `cron_alerts.php` | Every-5-min change alerts |
| `cron_evening_report.php` | Daily 23:59 report |
| `data/telegram_pending.json` | Pending OTPs (created automatically) |
| `data/alert_state.json` | Last alert state per router (created automatically) |

## Troubleshooting

- **No OTP link on the verify page:** bot token/username not filled
  in `config/telegram.php` — registration fell back to admin approval.
- **Bot doesn't reply:** webhook not set (step 3), or the token in
  `config/telegram.php` is wrong. Check
  `https://api.telegram.org/bot<TOKEN>/getWebhookInfo`.
- **"Wrong or expired OTP":** OTPs live 10 minutes. Register again,
  or admin → **New OTP** in the pending list.
- **Alerts never arrive:** user never pressed Start on the bot, or
  their `telegram_chat_id` is empty (Admin Panel → Users shows
  `📲 Telegram ❌`). Or the cron isn't running — check
  `crontab -l` and run `php cron_alerts.php` by hand once to see output.
- **Router shows Offline in the report but works in MT-API:** the
  cron runs on the server — check the stored host/port in the router
  list, and that the API user can connect from the server (VPN
  `11.11.11.x` or cloud address, port 8728/8729).
