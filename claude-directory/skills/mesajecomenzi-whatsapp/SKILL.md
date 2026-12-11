---
name: mesajecomenzi-whatsapp
description: Send Meta WhatsApp Business order updates, 1-tap Cash-on-Delivery (COD) confirmations, and AWB/locker tracking alerts, or design Meta-compliant UTILITY templates and HMAC-SHA256 verified webhooks.
---

# WhatsApp Order Alerts & 1-Tap COD Confirmation

Use this skill when connecting an online store (WooCommerce, Shopify, Magento 2, PrestaShop, OpenCart, or custom Node.js / PHP / Python backends) to WhatsApp order notifications, 1-tap Cash-on-Delivery (COD) interactive button confirmations, or AWB shipping alerts.

## 1. Using the Connected `mesajecomenzi` MCP Server

When the user configures their **mesajeComenzi API Key** (`wf_live_...`) during plugin setup:
1. Call `list_templates` first to check approved template names, categories (`UTILITY`), and variable placeholders (`{{1}}`, `{{2}}`, ...).
2. Call `send_whatsapp_template` to trigger an approved template (`order_confirmation`, `cod_confirmation`, `awb_generated`, `locker_arrived`, `review_request`).
3. Call `get_message_status` or `list_message_logs` to inspect delivery/read receipts (`sent`, `delivered`, `read`, `failed`) and customer 1-tap COD responses (`COD_CONFIRM:<order_id>` / `COD_CANCEL:<order_id>`).
4. Call `get_usage_stats` to inspect monthly conversation usage.

## 2. Standalone Meta WhatsApp Business Cloud API v22.0 Guidelines

When generating application code that integrates directly with Meta WhatsApp Business Cloud API:

### Phone Normalization (E.164 Digits)
Meta requires digits-only E.164 numbers without `+` or spaces (for example, Romanian `0740 123 456` becomes `40740123456`).

### Strict `UTILITY` Template Rules (Avoid 4x–7x `MARKETING` Fees)
- Never mix discounts, promo codes, upsells, or newsletter prompts into order/shipping templates — Meta's classifier automatically reclassifies mixed messages as `MARKETING`.
- Reference the specific order ID (`{{2}}`) and factual status (`registered`, `shipped with AWB {{3}}`, `arrived at locker {{3}}`).
- For 1-tap COD confirmation, use interactive quick-reply buttons with deterministic payloads (`COD_CONFIRM_<orderId>` and `COD_CANCEL_<orderId>`).

### Constant-Time Webhook Verification (`X-Hub-Signature-256`)
Always verify the raw request body against `X-Hub-Signature-256` (`sha256=<hex>`) using HMAC-SHA256 and `crypto.timingSafeEqual` before updating order status in the store database, and deduplicate incoming `messages[].id` (`wamid...`) so Meta webhook retries remain idempotent.

### Automatic SMS Fallback (`131026`)
When Meta webhook `statuses[]` reports error code `131026` (recipient phone does not have WhatsApp), trigger a concise transactional SMS fallback so the buyer still receives their AWB or locker PIN.
