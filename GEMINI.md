# mesajeComenzi — WhatsApp Business E-Commerce & 1-Tap COD Extension

You have access to the **mesajeComenzi.ro** extension and MCP server (`https://mesajecomenzi.ro/api/mcp`), as well as the standalone Meta WhatsApp Business Cloud API v22.0 workflow in `skills/mesajecomenzi-whatsapp/SKILL.md`.

## When to Use
- Sending automated WhatsApp order confirmations, 1-tap Cash-on-Delivery (COD / Ramburs) interactive confirmations, AWB tracking updates, or Sameday Easybox / FAN Courier FANbox locker arrival alerts.
- Designing Meta-compliant `UTILITY` templates (avoiding promotional phrasing that triggers `MARKETING` reclassification).
- Verifying `X-Hub-Signature-256` HMAC-SHA256 webhooks from Meta Cloud API or handling `131026` SMS fallback.

## MCP Tools (`mesajecomenzi`)
When `MESAJECOMENZI_API_KEY` (`wf_live_...`) is set in the environment:
- `send_whatsapp_template` — Send an approved Meta WhatsApp Business template (`order_confirmation`, `cod_confirmation`, `awb_generated`, `locker_arrived`, `review_request`).
- `list_templates` — List approved WhatsApp templates, categories, and variable placeholders.
- `list_message_logs` — Inspect delivery and read receipts (`sent`, `delivered`, `read`, `failed`).
- `get_message_status` — Inspect full delivery timeline and customer 1-tap COD button reply.
- `get_usage_stats` — Check active plan and monthly conversation usage.

If `MESAJECOMENZI_API_KEY` is not set, follow the standalone Meta WhatsApp Cloud API v22.0 workflow documented in `skills/mesajecomenzi-whatsapp/SKILL.md` and `skills/mesajecomenzi-whatsapp/references/meta-cloud-api-reference.md`.
