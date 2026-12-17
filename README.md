# Woo Webhook Relay

[![CI](https://github.com/rahmatanik/woo-webhook-relay/actions/workflows/ci.yml/badge.svg)](https://github.com/rahmatanik/woo-webhook-relay/actions/workflows/ci.yml) ![WordPress](https://img.shields.io/badge/WordPress-6.4%2B-21759B?logo=wordpress&logoColor=white) ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue) ![WooCommerce](https://img.shields.io/badge/WooCommerce-8%2B%20%7C%20HPOS-96588A?logo=woocommerce&logoColor=white)

Send WooCommerce order events to **n8n, Make, Zapier, GoHighLevel, a CRM or your own API** — as small,
predictable JSON instead of the full WooCommerce REST payload, signed with HMAC and delivered in the
background with retries.

## Why not the built-in webhooks?

| | Built-in Woo webhooks | Woo Webhook Relay |
|---|---|---|
| Payload | full REST object (large) | compact, stable schema |
| Per-status routing | ❌ | `order.status.completed`, wildcards |
| Retries | disabled after failures | exponential backoff via Action Scheduler |
| Signature | base64 | `sha256=<hex>` (GitHub-style, easy to verify) |
| Block checkout | ✅ | ✅ (Store API hook) |
| HPOS | ✅ | ✅ declared compatible |

## Setup

**WooCommerce → Webhook Relay**

```
order.created                               | https://hook.eu1.make.com/abc123
order.status.completed,order.status.refunded | https://n8n.example.com/webhook/woo
order.status.*                              | https://api.example.com/orders/events
```

Press **Send test event** to check connectivity. Deliveries and failures are logged under
WooCommerce → Status → Logs (`woo-webhook-relay`).

## Payload

```json
{
  "event": "order.status.completed",
  "id": "3f0c…-uuid",
  "site": "https://shop.example.com",
  "occurred_at": "2026-12-10T08:00:00+00:00",
  "order": {
    "id": 42, "number": "1042", "status": "completed", "previous_status": "processing",
    "currency": "BDT", "total": "1500.00", "payment_method": "cod",
    "customer": { "first_name": "Ana", "email": "ana@example.com", "phone": "+8801712345678" },
    "items": [{ "product_id": 7, "sku": "TS-1", "name": "T-shirt", "quantity": 2, "total": "1500.00" }]
  }
}
```

Headers: `X-Relay-Signature: sha256=…`, `X-Relay-Timestamp`, `X-Relay-Delivery` (idempotency key), `X-Relay-Attempt`.
Verification example: [`examples/verify-node.js`](examples/verify-node.js).

## Hooks

- `wwr_payload` — filter the payload before sending
- `wwr_order_meta` — add custom fields to `order.meta`
- `wwr_delivery_failed` — action fired after the final failed attempt

Retry schedule: 1 min, 2 min, 4 min, 8 min, 16 min (6 attempts). Network errors, 408, 429 and 5xx are retried; other 4xx are not.

## Tests

```bash
php tests/run.php
```

## License

GPL-2.0-or-later © Rahmat Ullah
