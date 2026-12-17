# mesajeComenzi — WhatsApp Business, 1-Tap COD & AI Sales MCP

Official Claude plugin for **[mesajeComenzi.ro](https://mesajecomenzi.ro)** — connect online stores (WooCommerce, Shopify, Gomag, Magento 2, PrestaShop, OpenCart, or custom backends) to **Meta WhatsApp Business Cloud API** via **OAuth 2.1 PKCE** (1-click login, revocable anytime in Integrări & API → Chei API) or static API key.

## Included Components
- **Remote MCP Server (`mesajecomenzi` v1.3, OAuth 2.1 PKCE):** `https://mesajecomenzi.ro/api/mcp`
  - **Public (No Auth):**
    - `audit_whatsapp_template` — Instant `UTILITY` vs `MARKETING` audit & Meta structural validation
  - **Messaging & Account:**
    - `send_whatsapp_template` — Send approved WhatsApp Business templates (`mcp:write`)
    - `list_templates` — List templates, approval statuses, and categories
    - `list_message_logs` — Inspect delivery and read receipts (`queued` / `sent` / `delivered` / `read` / `failed`)
    - `get_message_status` — Check delivery timeline and 1-tap COD customer button reply
    - `get_usage_stats` — View active plan, monthly message usage, and AI quota
  - **Mini-Inbox 24h:**
    - `list_conversations` — List customer conversations, unread counts, and active 24h Meta window
    - `get_conversation_messages` — Read full chronological message history for a phone number
    - `reply_conversation` — Send a free-text reply inside an active 24h Meta window (`mcp:write`)
  - **Appointments, Packages & Broadcasts:**
    - `list_appointments` — List Google Calendar / manual appointments, reminders & deposits
    - `list_session_packages` — List client session packages (total, used, remaining sessions)
    - `list_campaigns` — List WhatsApp broadcast campaigns and delivery metrics
  - **AI Sales Agent & Dry-Run Simulator:**
    - `list_sales_leads` — List AI-qualified leads (score, interest, budget, city, CRM export)
    - `search_product_catalog` — Search synced WooCommerce/Shopify/CSV catalog with live prices & stock
    - `simulate_whatsapp_ai_reply` — Safe dry-run simulation of the WhatsApp AI Assistant & Sales Agent
- **Agent Skill (`skills/mesajecomenzi-whatsapp/SKILL.md`):** Complete guide for Meta WhatsApp Business Cloud API `UTILITY` template compliance, HMAC-SHA256 webhook signature verification, and 1-tap COD confirmation flows.

## Links
- Documentation: https://mesajecomenzi.ro/docs#mcp
- OAuth 2.1 Metadata: https://mesajecomenzi.ro/.well-known/oauth-authorization-server
- Privacy Policy: https://mesajecomenzi.ro/confidentialitate
- License: MIT
