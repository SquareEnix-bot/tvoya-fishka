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

Theme `.env` (gitignored) or DDEV `web_environment`:

```env
TELEGRAM_BOT_TOKEN=REPLACE_ME
TELEGRAM_WEBHOOK_SECRET=REPLACE_ME
TELEGRAM_ADMIN_CHAT_ID=REPLACE_ME
```

DDEV example (project root `.ddev/config.yaml`):

```yaml
web_environment:
  - TELEGRAM_BOT_TOKEN=REPLACE_ME
  - TELEGRAM_WEBHOOK_SECRET=REPLACE_ME
  - TELEGRAM_ADMIN_CHAT_ID=REPLACE_ME
```

Then `ddev restart`.

## Set webhook

Webhook URL (site must be reachable by Telegram — use `ddev share` / tunnel for local):

```text
https://<public-host>/wp-json/fishka/v1/telegram/webhook
```

With BotFather token available in the environment:

```bash
curl -sS "https://api.telegram.org/bot${TELEGRAM_BOT_TOKEN}/setWebhook" \
  -H 'Content-Type: application/json' \
  -d "{\"url\":\"https://<public-host>/wp-json/fishka/v1/telegram/webhook\",\"secret_token\":\"${TELEGRAM_WEBHOOK_SECRET}\",\"allowed_updates\":[\"message\",\"callback_query\"],\"drop_pending_updates\":true}"
```

Telegram will send header `X-Telegram-Bot-Api-Secret-Token` matching `TELEGRAM_WEBHOOK_SECRET`.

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
