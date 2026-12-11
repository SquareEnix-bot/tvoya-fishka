# Telegram table booking (MVP)

PHP/WordPress package inside the theme. DDEV hosts the Telegram webhook via WP REST — no separate Node process required.

## Architecture

| Layer | Responsibility |
|-------|----------------|
| `Fishka_Booking_Bot` | Inline keyboards, conversation state (transients) |
| `Fishka_Booking_Service` | Availability, soft-hold, overlaps, status transitions |
| `wp_fishka_tables` / `wp_fishka_bookings` | Persistence |
| `Fishka_Booking_Admin` | Approve / reject in WP admin |
| `Fishka_Booking_Notify` | Telegram messages to guest + admin chat |

Guests are identified by **Telegram user id** only (no WP accounts).

## Secrets (do not commit real values)

Prefer **DDEV `web_environment`** (project root) so secrets work regardless of which theme directory is active. Theme `.env` also works via `fishka_env()`.

```env
TELEGRAM_BOT_TOKEN=REPLACE_ME
TELEGRAM_WEBHOOK_SECRET=REPLACE_ME
TELEGRAM_ADMIN_CHAT_ID=REPLACE_ME
```

DDEV (edit `~/ddevSites/tvoya-fishka/.ddev/config.yaml`):

```yaml
web_environment:
  - TELEGRAM_BOT_TOKEN=REPLACE_ME
  - TELEGRAM_WEBHOOK_SECRET=REPLACE_ME
  - TELEGRAM_ADMIN_CHAT_ID=REPLACE_ME
```

Then `ddev restart`. Never commit real tokens.

## Local testing (`ddev share`)

Telegram cannot reach `*.ddev.site`. Use `ddev share` (ngrok by default) or another tunnel so the webhook is public HTTPS.

### 0. Use the booking worktree theme

Primary checkout may stay on `feature/event-details`. Booking code lives in the sibling theme directory:

```bash
cd ~/ddevSites/tvoya-fishka
ddev wp theme activate tvoya-fishka-telegram-booking
```

(Directory slug = theme to activate. Switch back later with `ddev wp theme activate tvoya-fishka`.)

### 1. Start DDEV + set env

```bash
cd ~/ddevSites/tvoya-fishka
ddev start
```

Put real values in `.ddev/config.yaml` `web_environment` (or theme `.env` under the **active** theme), then:

```bash
ddev restart
ddev wp fishka-booking-doctor
```

Expect `TELEGRAM_BOT_TOKEN: set (… chars)` (not `MISSING` / `PLACEHOLDER`).

### 2. Open a public tunnel

In a dedicated terminal (blocks while sharing):

```bash
cd ~/ddevSites/tvoya-fishka
ddev share
```

Copy the public HTTPS origin (example shape: `https://xxxx.ngrok-free.app`). Leave this running.

Alternatives:

```bash
ddev share --provider=cloudflared
# or: ngrok http 80  (point at the project’s published host/port from `ddev describe`)
```

### 3. Point Telegram at the tunnel webhook

Webhook path is always:

```text
https://<public-host>/wp-json/fishka/v1/telegram/webhook
```

**Preferred (WP-CLI, no token on argv):**

```bash
ddev wp fishka-booking-set-webhook 'https://xxxx.ngrok-free.app'
ddev wp fishka-booking-webhook-info
```

**Manual curl** (token only in your shell env — do not commit):

```bash
export TELEGRAM_BOT_TOKEN='…'          # from BotFather
export TELEGRAM_WEBHOOK_SECRET='…'     # same as DDEV env
export PUBLIC_BASE='https://xxxx.ngrok-free.app'

curl -sS "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/setWebhook" \
  -H 'Content-Type: application/json' \
  -d "{\"url\":\"${PUBLIC_BASE}/wp-json/fishka/v1/telegram/webhook\",\"secret_token\":\"${TELEGRAM_WEBHOOK_SECRET}\",\"allowed_updates\":[\"message\",\"callback_query\"],\"drop_pending_updates\":true}"
```

Telegram sends header `X-Telegram-Bot-Api-Secret-Token` matching `TELEGRAM_WEBHOOK_SECRET`.

### 4. Smoke `/start`

1. Open the bot in Telegram → send `/start`.
2. Expect the main menu (Забронювати / Мої бронювання).
3. Walk Book → date → slot → table → players; confirm a **pending** row under WP **Bookings**.
4. Approve/reject in admin; bot should notify the guest.
5. When done: stop `ddev share` (Ctrl+C). Re-run set-webhook after each new share URL.

### WP-CLI helpers

| Command | Purpose |
|---------|---------|
| `ddev wp fishka-booking-doctor` | Env/DB readiness (masks secrets) |
| `ddev wp fishka-booking-set-webhook <https://public-host>` | `setWebhook` to tunnel + path |
| `ddev wp fishka-booking-webhook-info` | `getWebhookInfo` (URL / last error) |

## Bot REST (also under `fishka/v1`)

- `GET /booking/availability?date=YYYY-MM-DD&slot_type=time|full_day&slot_id=…`
- `POST /booking/requests`
- `GET /booking/me?telegram_user_id=…`
- `POST /booking/{id}/cancel` body `{ "telegram_user_id": … }`
- `POST /booking/{id}/approve` / `reject` (WP capability)
- `GET /booking/admin`

Bot-facing routes accept `X-Fishka-Bot-Secret: <TELEGRAM_WEBHOOK_SECRET>` when a secret is configured.

## Rules (enforced in service)

- Only **available** tables for the requested window
- **full_day** occupies the configured business day window
- **pending** is a soft-hold until `hold_expires_at` (default 30 min)
- No overlapping pending/confirmed bookings on the same table
- Statuses: `pending | confirmed | rejected | cancelled | expired`
