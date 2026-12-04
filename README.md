# MT-API — MikroTik Control Panel

A secure, full-control PHP panel for MikroTik RouterOS, built for
managing many hotspot routers (camps) for many users. Same login and
per-user routers as Reset-App, with a full dashboard UI.

## What it does

- **Login first** — the first account created is Admin. New accounts
  verify with a **Telegram OTP** (see below) instead of waiting for
  admin approval; if the Telegram bot is not configured, new accounts
  wait for admin approval as before.
- **Router selector** — each user only ever sees **their own** routers
  (`data/mikrotiks_<username>.json`); the admin sees all routers.
- **Live status** — identity, version, board (with model photo), uptime,
  CPU, memory.
- **Quick Voucher Reset** — same reset as Reset-App (MAC reset, kick
  active session, clear cookie, reset counters).
- **Hotspot** — Users (search, reset, disable/enable, delete), Active
  sessions, Hosts, IP Bindings, Cookies, User Profiles (with Mikhmon
  on-login expiry + Monitor Profile scheduler).
- **Cards / Vouchers** — generate vouchers (batch, profiles, time/data
  limits) and print them (Default / QR / Small formats).
- **Report** — Sale Report from the router's own Mikhmon sale scripts
  (used vouchers, priced 1 day = 1 AED when no price is stored),
  Sale by Profile, date/profile/search filters, CSV / Print-PDF.
- **VPN** — PPP Secrets, PPP Active, WireGuard peers, IPsec Peers
  and Policies.
- **Interfaces** — live TX/RX per interface (auto-refresh), WAN/LAN
  traffic rings on the Dashboard, enable/disable/edit.
- **Tools / System** — DHCP Leases, System Log, Resources, System Health
  (temperature / voltage / fan, if the board reports them).
- **Admin Panel** — `admin.php`: pending approvals, users (add, edit,
  change password, delete), all MikroTiks (edit/delete/assign to a
  user), MikroTiks-by-User, Add MikroTik for a User.
- **Telegram alerts + evening report** — per-user alerts (router
  offline, WAN1/WAN2 down, VPN disconnected — only on state change)
  and a daily report at **23:59 Asia/Dubai** listing each router
  1-by-1 with online users and today's sales. See
  [README-TELEGRAM.md](README-TELEGRAM.md).

## Security

- Token auth on every call (`login.php` → token in `data/tokens.json`).
- `api.php` is the ONLY file that talks to a router. The browser never
  gets a router host, user or password — it only sends `identity` +
  `action`. `api.php` checks the identity belongs to the logged-in
  user (or the admin), validates RouterOS `.id` (`*123`) and voucher
  names, whitelists actions, and limits lists to 5000 rows.
- Passwords are never returned in any list/detail response.
- Router passwords stay on the server, in `data/mikrotiks_*.json`.
- `data/.htaccess` blocks direct web access to `data/`.
- Reboot is Admin only (403 for normal users).
- A Telegram bot can **never** message a user who has not pressed
  Start on it — that is a Telegram rule, and it is what makes the
  OTP link trustworthy (see [README-TELEGRAM.md](README-TELEGRAM.md)).

## Requirements

- PHP 8.x with `php-curl` and `php-sockets`, Apache, Composer.
- `vendor/autoload.php` via `composer install` in the MT-API folder.
- RouterOS API enabled on each router, with an API user (e.g. `api`)
  that can read/write hotspot users. For routers reached directly
  over the internet, restrict the API service to the panel server's
  IP (`/ip service set api address=<server IP>/32`).

## Install on Ubuntu

```bash
# On the VM, the MT-API folder is /var/www/html/MT-API
sudo cp -r MT-API/* /var/www/html/MT-API/
cd /var/www/html/MT-API/
sudo composer install
sudo chown -R www-data:www-data data
sudo chmod 755 data

# Keep your same accounts + routers from Reset-App (optional, recommended):
sudo cp /var/www/html/Reset-App/data/users.json /var/www/html/Reset-App/data/tokens.json data/
sudo cp /var/www/html/Reset-App/data/mikrotiks_*.json data/
sudo chown www-data:www-data data/*.json
```

Open: `https://dubai143.mywire.org/MT-API/` — or `http://<vm-ip>/MT-API/`
Login with your Reset-App username/password if you copied the data files.
If you did NOT copy them, Create Account first (that account becomes Admin),
then **+ Add Router**.

## Telegram setup (summary)

Full steps: [README-TELEGRAM.md](README-TELEGRAM.md).

1. Telegram → `@BotFather` → `/newbot` → copy the token + bot username.
2. On the server, copy `config/telegram.example.php` to
   `config/telegram.php` and paste the real token + username there.
3. Set the webhook once:
   `https://api.telegram.org/bot<TOKEN>/setWebhook?url=https://dubai143.mywire.org/MT-API/telegram_webhook.php`
4. Add the crons (`crontab -e`):
   ```cron
   */5 * * * * php /var/www/html/MT-API/cron_alerts.php
   59 23 * * * php /var/www/html/MT-API/cron_evening_report.php
   ```

New users then register with a mandatory Telegram username, get a
6-digit OTP (10 min), open the bot deep link, and are auto-approved
and auto-logged-in. Each user only gets alerts/reports for their own
routers. Alerts also work with the browser closed — they come from
the server cron via Telegram, not from the browser.

## Files

```
MT-API/
  index.php            dashboard + login/register UI
  api.php              secure RouterOS proxy — status/users/active/interfaces/
                       dhcp/logs/reset/toggle/remove/kick/reboot/profiles/
                       vouchers/sales/VPN/WireGuard/IPsec
  auth.php             users/tokens/admin/approval helpers
  mikrotik_store.php   per-user router file helpers
  login.php / register.php / verify_otp.php / check_otp_status.php
  get_mikrotiks.php / get_mikrotik.php
  add_mikrotik.php / edit_mikrotik.php / delete_mikrotik.php
  admin.php / admin_users.php / admin_mikrotiks.php
  telegram.php / telegram_webhook.php / config/telegram.php
  cron_alerts.php / cron_evening_report.php / cron_router.php
  composer.json        evilfreelancer/routeros-api-php
  logo.png             FNA logo
  photos/              router model photos
  data/                users.json, tokens.json, mikrotiks_<username>.json
                       — created on first use, NEVER committed (see below)
```

## What is NOT in this repo (and why)

This project is safe to publish on GitHub because secrets and user
data are excluded by `.gitignore`:

| Excluded | Why |
|---|---|
| `data/*.json` | User accounts + password hashes, login tokens, routers **with their API passwords**, OTPs, alert state. Created on the server on first use. `data/.htaccess` **is** committed — it blocks web access to `data/`. |
| `config/telegram.php`, `telegram_config.php` | The real Telegram bot token. Only `config/telegram.example.php` (placeholders) is committed. |
| `import_sajad.php` | A one-time import script containing real router hostnames, VPN IPs and API ports. Run-once script — never publish it. |
| `vendor/` | Composer dependencies. Install with `composer install`. |
| `.env`, `*.pem`, `*.key` | Local secrets, if any. |

Before pushing, run `git status` and check that no `data/*.json`,
token file or `import_sajad.php` is listed. If one ever was committed
by mistake, rotate the affected passwords/tokens — deleting the file
from a later commit does **not** remove it from git history.

## Licence

Private project — Future Networks Academy. Not licensed for public
reuse unless the owner says so.
