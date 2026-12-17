---
name: mesajecomenzi-whatsapp
description: Audit Meta WhatsApp UTILITY vs MARKETING templates (no auth required), send 1-tap COD & AWB order notifications, manage 24h Mini-Inbox conversations, inspect Google Calendar appointments, session packages, broadcast campaigns, product catalog, AI sales leads, and run dry-run WhatsApp AI simulations via mesajeComenzi.ro MCP (OAuth 2.1 PKCE) or standalone Meta Cloud API v22.0.
---

# WhatsApp Business, 1-Tap COD & AI Sales Automation

Use this skill when connecting an online store or service business (WooCommerce, Shopify, Gomag, Magento 2, PrestaShop, OpenCart, Google Calendar, or custom Node.js / PHP / Python backends) to WhatsApp Business Cloud API order notifications, 1-tap Cash-on-Delivery (COD) confirmations, 24h customer support, appointments, or AI sales workflows.

## 1. Using the Connected `mesajecomenzi` MCP Server (OAuth 2.1 PKCE or API Key)

### Public Tool (Works Without Authentication)
- Call `audit_whatsapp_template` first to verify whether a WhatsApp template will be classified as `UTILITY` or `MARKETING` and check Meta's structural rules (`{{1}}` numbering, length limits, no leading/trailing variables).

### Connected Organization Tools (OAuth 2.1 1-Click or `wf_live_...`)
1. **Templates & Sending:** Call `list_templates` to check approved template names/categories, `send_whatsapp_template` (requires `mcp:write`) to trigger approved templates, `list_message_logs` / `get_message_status` to check DLR (`sent`/`delivered`/`read`/`failed`) and 1-tap COD replies, and `get_usage_stats` for monthly message + AI quotas.
2. **24h Mini-Inbox:** Call `list_conversations` (filterable by `unread_only` / `open_window_only`), `get_conversation_messages` for chronological context, and `reply_conversation` (requires `mcp:write`) to reply safely inside an active 24h Meta customer-care window.
3. **Appointments, Packages & Broadcasts:** Call `list_appointments`, `list_session_packages`, and `list_campaigns` to inspect schedules, remaining sessions, deposit status, and broadcast delivery progress.
4. **AI Sales Agent & Safe Dry-Run Testing:** Call `search_product_catalog` to search synced products with live price/stock, `list_sales_leads` to inspect qualified leads, and `simulate_whatsapp_ai_reply` to test draft knowledge-base rules or customer questions with **zero real WhatsApp messages, Calendar writes, or CRM webhooks**.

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
