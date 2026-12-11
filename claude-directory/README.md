# mesajeComenzi — WhatsApp Order Alerts & 1-Tap COD Confirmation

Official Claude plugin for **[mesajeComenzi.ro](https://mesajecomenzi.ro)** — connect online stores (WooCommerce, Shopify, Gomag, Magento 2, PrestaShop, OpenCart, or custom backends) to **Meta WhatsApp Business Cloud API** for automated order confirmations, 1-tap Cash-on-Delivery (COD) interactive buttons, and AWB / locker tracking notifications.

## Included Components
- **Remote MCP Server (`mesajecomenzi`):** `https://mesajecomenzi.ro/api/mcp`
  - `send_whatsapp_template` — Send approved WhatsApp Business templates
  - `list_templates` — List templates, approval statuses, and placeholders
  - `list_message_logs` — Inspect delivery and read receipts (`sent` / `delivered` / `read` / `failed`)
  - `get_message_status` — Check delivery timeline and 1-tap COD customer button reply
  - `get_usage_stats` — View active plan and monthly message usage
- **Agent Skill (`skills/mesajecomenzi-whatsapp/SKILL.md`):** Complete guide for Meta WhatsApp Business Cloud API `UTILITY` template compliance, HMAC-SHA256 webhook signature verification, and 1-tap COD confirmation flows.

## Links
- Documentation: https://mesajecomenzi.ro/docs
- Privacy Policy: https://mesajecomenzi.ro/confidentialitate
- License: MIT
