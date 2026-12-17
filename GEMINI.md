# mesajeComenzi — WhatsApp Business E-Commerce, 1-Tap COD & AI Sales Extension

You have access to the **mesajeComenzi.ro** extension and Remote MCP server (`https://mesajecomenzi.ro/api/mcp`, supporting **OAuth 2.1 PKCE** 1-click sign-in and `Authorization: Bearer wf_live_...`), plus the standalone Meta WhatsApp Business Cloud API v22.0 workflow in `skills/mesajecomenzi-whatsapp/SKILL.md`.

## When to Use
- Auditing Meta WhatsApp templates for `UTILITY` vs `MARKETING` compliance before submission (works with zero authentication via `audit_whatsapp_template`).
- Sending automated WhatsApp order confirmations, 1-tap Cash-on-Delivery (COD / Ramburs) interactive confirmations, AWB tracking updates, or Sameday Easybox / FAN Courier FANbox locker arrival alerts.
- Reading and replying to WhatsApp Mini-Inbox conversations within the free 24h Meta customer-care window.
- Inspecting Google Calendar appointments, multi-session packages, broadcast campaigns, live synced product catalog, qualified AI sales leads, or dry-run testing the WhatsApp AI assistant.
- Verifying `X-Hub-Signature-256` HMAC-SHA256 webhooks from Meta Cloud API or handling `131026` SMS fallback.

## MCP Tools (`mesajecomenzi` — 15 Tools)

### Public Tool (No Authentication Required)
- `audit_whatsapp_template` — Classify `UTILITY` vs `MARKETING`, detect promotional phrases, and validate Meta structural rules (`{{1}}`, length, boundaries).

### Authenticated Tools (OAuth 2.1 PKCE or `MESAJECOMENZI_API_KEY`)
- `send_whatsapp_template` — Send an approved Meta WhatsApp Business template (`mcp:write`).
- `list_templates` — List WhatsApp templates filtered by `status` and `category`.
- `list_message_logs` — Inspect delivery and read receipts (`queued`, `sent`, `delivered`, `read`, `failed`).
- `get_message_status` — Inspect full delivery timeline and customer 1-tap COD button reply.
- `get_usage_stats` — Check active plan, monthly message usage, and monthly AI quota.
- `list_conversations` — List WhatsApp Mini-Inbox threads grouped by customer with unread counts and 24h window status.
- `get_conversation_messages` — Read chronological message history for a customer phone number.
- `reply_conversation` — Send a free-text WhatsApp reply inside an active 24h customer-care window (`mcp:write`).
- `list_appointments` — List synced Google Calendar / manual appointments with reminder and deposit status.
- `list_session_packages` — List client multi-session packages (total, used, remaining sessions, expiry).
- `list_campaigns` — List WhatsApp broadcast campaigns and delivery counts.
- `list_sales_leads` — List leads qualified by the WhatsApp AI Sales Agent (score, budget, city, CRM export status).
- `search_product_catalog` — Search synced WooCommerce/Shopify/CSV product catalog by query, SKU, budget, and stock.
- `simulate_whatsapp_ai_reply` — Safe dry-run simulation of the WhatsApp AI Support & Sales Agent (zero real messages or Calendar/CRM writes).

If the user is not connected to `mesajecomenzi.ro`, follow the standalone Meta WhatsApp Cloud API v22.0 workflow in `skills/mesajecomenzi-whatsapp/SKILL.md` and `skills/mesajecomenzi-whatsapp/references/meta-cloud-api-reference.md`.
