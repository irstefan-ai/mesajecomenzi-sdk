# mesajeComenzi — WhatsApp Business, 1-Tap COD & AI Sales

Official integration for [mesajeComenzi.ro](https://mesajecomenzi.ro), helping online stores (WooCommerce, Shopify, Gomag, Magento 2, PrestaShop, OpenCart, and custom backends) manage Meta WhatsApp Business Cloud API workflows using OAuth 2.1 PKCE sign-in.

## Data & Privacy

When you authorize your account via OAuth 2.1 PKCE, requests are sent to mesajeComenzi.ro (and, when sending messages, forwarded to Meta WhatsApp Business Cloud API) using only the parameters you provide, such as recipient phone numbers, template names, order IDs, or catalog search terms. You can choose read-only or write access during sign-in and revoke access anytime from your account dashboard. The public template audit tool runs without authentication and only evaluates the template text you submit.

## Included Tools

- **Public Template Audit (No Sign-In Required):**
  - `audit_whatsapp_template` — Instant UTILITY vs MARKETING classification audit and Meta structural checks.
- **Messaging & Account:**
  - `send_whatsapp_template` — Send an approved WhatsApp Business template (`mcp:write`).
  - `list_templates` — List approved templates, statuses, and categories.
  - `list_message_logs` — Inspect delivery and read receipts (`queued`, `sent`, `delivered`, `read`, `failed`).
  - `get_message_status` — Check delivery timeline and 1-tap COD customer reply.
  - `get_usage_stats` — View active plan, monthly message quota, and AI reply quota.
- **24h Customer Inbox:**
  - `list_conversations` — List customer conversations, unread counts, and active 24h Meta windows.
  - `get_conversation_messages` — Read chronological message history for a phone number.
  - `reply_conversation` — Send a free-text reply inside an active 24h Meta window (`mcp:write`).
- **Appointments, Session Bundles & Broadcasts:**
  - `list_appointments` — List Google Calendar and manual appointments, reminders, and deposits.
  - `list_session_packages` — List client session bundles (total, used, remaining sessions).
  - `list_campaigns` — List WhatsApp broadcast campaigns and delivery metrics.
- **AI Sales Assistant & Dry-Run Simulator:**
  - `list_sales_leads` — List AI-qualified leads with score, interest, budget, city, and CRM sync status.
  - `search_product_catalog` — Search synced WooCommerce, Shopify, or CSV product catalog with live prices and stock.
  - `simulate_whatsapp_ai_reply` — Safe dry-run simulation of the WhatsApp AI Support and Sales Assistant with zero outbound messages.

## Included Skill

- **mesajecomenzi-whatsapp** — Workflow guidance for Meta WhatsApp Business Cloud API UTILITY template compliance, HMAC-SHA256 webhook verification, and 1-tap COD confirmation flows.

## Links

- [Documentation](https://mesajecomenzi.ro/docs#mcp)
- [Privacy Policy](https://mesajecomenzi.ro/confidentialitate)
- License: MIT
