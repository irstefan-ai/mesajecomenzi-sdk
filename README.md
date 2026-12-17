# mesajeComenzi.ro — Official CLI, MCP Server (OAuth 2.1) & E-Commerce Integrations

Official open-source developer tools, AI agent plugins (ChatGPT, Claude, OpenAI Codex, Gemini CLI, Cursor, Antigravity), and store modules for **[mesajeComenzi.ro](https://mesajecomenzi.ro)** — automated Meta WhatsApp Business Cloud API notifications for online stores (**WooCommerce**, **Shopify**, **Gomag**, **Magento 2**, **PrestaShop**, **OpenCart**, and **REST API**).

- **1-Tap COD Confirmation & Scut Ramburs** (COD risk score, Blacklist/Whitelist, +2h auto-reminder, +24h expiry, COD-to-Prepaid card link & WhatsApp address correction)
- **Automated AWB & Locker Notifications** (`awb_generated` + `locker_arrived` for Sameday Easybox, FAN Courier / FANbox, Cargus, DPD, GLS)
- **24/7 WhatsApp AI Support & Sales Agent** (live WooCommerce/Shopify/CSV product catalog recommendations, Google Calendar conversational booking, CRM lead qualification & dry-run simulator)
- **Mini-Inbox 24h, Google Calendar Appointments, Session Packages & Broadcast Campaigns**
- **Automatic SMS Fallback (`131026`)** via SMSO.ro / SendSMS.ro / Webhook when a phone has no WhatsApp
- **Utility vs. Marketing Classifier + AI Rewriter + Quiet Hours (21:00–09:00) & STOP Opt-Out**

## Official Links
- Website: https://mesajecomenzi.ro
- REST API, SDKs & MCP Documentation: https://mesajecomenzi.ro/docs#mcp
- OpenAPI 3.1 Specification: https://mesajecomenzi.ro/openapi.json
- Official Remote MCP Server (Streamable HTTP + OAuth 2.1 PKCE): `https://mesajecomenzi.ro/api/mcp`
- OAuth 2.1 Protected Resource Metadata (RFC 9728): `https://mesajecomenzi.ro/.well-known/oauth-protected-resource`
- OAuth 2.1 Authorization Server Metadata (RFC 8414): `https://mesajecomenzi.ro/.well-known/oauth-authorization-server`
- Free WhatsApp Template Classifier (Utility vs. Marketing): https://mesajecomenzi.ro/verificator-sabloane-whatsapp

---

## Repository Contents

| Directory | Platform / Tool | Description |
| --- | --- | --- |
| [`cli/`](./cli) | Node.js CLI (`mesajecomenzi`) | Command-line tool to inspect templates, check DLR message logs, and trigger approved WhatsApp templates |
| [`skills/mesajecomenzi-whatsapp/`](./skills/mesajecomenzi-whatsapp) | Agent Skill (`SKILL.md`) | Portable AI agent skill for ChatGPT, Claude Code, Cursor, Codex, and Agensi.io (`npx skills add irstefan-ai/mesajecomenzi-sdk`) |
| [`claude-directory/`](./claude-directory) | Claude Directory Bundle | Official Anthropic Claude Desktop / Claude.ai plugin bundle with OAuth 2.1 PKCE auto-discovery |
| [`integrations/woocommerce/`](./integrations/woocommerce) | WooCommerce (WordPress) | Single-file PHP plugin with CurieRO / Sameday / FAN AWB extraction and COD status callback |
| [`integrations/magento/`](./integrations/magento) | Magento 2 / Adobe Commerce | Observer + Cron module (`MesajeComenzi_Notifications`) |
| [`integrations/prestashop/`](./integrations/prestashop) | PrestaShop 1.7 / 8 | Native PrestaShop order & tracking webhook module |
| [`integrations/opencart/`](./integrations/opencart) | OpenCart 3 / 4 | OCMOD / Extension module for order & shipping notifications |

---

## MCP Server v1.3 & AI Agent Plugins (ChatGPT / Claude / Codex / Gemini / Cursor / Antigravity)

### 1-Click OAuth 2.1 Connection (ChatGPT & Claude.ai Web Connectors)
Add Remote MCP URL **`https://mesajecomenzi.ro/api/mcp`** with **OAuth** authentication:
- **ChatGPT:** `Settings → Connectors → Developer Mode → Create` → URL `https://mesajecomenzi.ro/api/mcp` → OAuth auto-discovers `/.well-known/oauth-protected-resource` + PKCE `S256` and opens `https://mesajecomenzi.ro/oauth/authorize` for 1-click consent.
- **Claude.ai:** `Settings → Connectors → Add custom connector` → URL `https://mesajecomenzi.ro/api/mcp` → OAuth 2.1 1-click login.
- You can choose `mcp:read` only or `mcp:read mcp:write`, and revoke any OAuth grant anytime in **Integrări & API → Chei API**.
- **Zero-Auth Public Tool:** `audit_whatsapp_template` works even without authentication (`No Auth`).

### One-Command CLI Installation
- **Anthropic Claude Code:**
  ```bash
  claude mcp add --transport http mesajecomenzi https://mesajecomenzi.ro/api/mcp
  # or install plugin marketplace:
  /plugin marketplace add irstefan-ai/mesajecomenzi-sdk
  ```
- **OpenAI Codex CLI:**
  ```bash
  codex mcp add mesajecomenzi --url https://mesajecomenzi.ro/api/mcp
  # or install plugin marketplace:
  codex plugin marketplace add irstefan-ai/mesajecomenzi-sdk
  ```
- **Google Gemini CLI (Official Extensions Gallery):**
  ```bash
  gemini extensions install https://github.com/irstefan-ai/mesajecomenzi-sdk
  ```
- **Universal Agent Skills (`skills.sh` / Cursor / Windsurf / Antigravity):**
  ```bash
  npx skills add irstefan-ai/mesajecomenzi-sdk
  ```

### Direct `mcp.json` Configuration (Static API Key — Headless / CI / Cursor / Antigravity)

```json
{
  "mcpServers": {
    "mesajecomenzi": {
      "url": "https://mesajecomenzi.ro/api/mcp",
      "headers": {
        "Authorization": "Bearer wf_live_YOUR_API_KEY"
      }
    }
  }
}
```

### Available MCP Tools (15 Tools)

| Category | Tool | Auth | Description |
| --- | --- | --- | --- |
| **Meta Audit** | `audit_whatsapp_template` | Public (No Auth) | Audit `UTILITY` vs `MARKETING` classification, promotional triggers & Meta structural rules (`{{1}}`, length, boundaries) |
| **Messaging** | `send_whatsapp_template` | OAuth (`mcp:write`) / API Key | Send an approved WhatsApp Business template with quota, blacklist & `STOP` opt-out guards |
| **Messaging** | `list_templates` | OAuth (`mcp:read`) / API Key | List templates filtered by Meta approval `status` and `category` |
| **Messaging** | `list_message_logs` | OAuth (`mcp:read`) / API Key | Filter delivery/read receipts (`queued` / `sent` / `delivered` / `read` / `failed`) |
| **Messaging** | `get_message_status` | OAuth (`mcp:read`) / API Key | Inspect full delivery timeline and interactive 1-tap COD reply |
| **Account** | `get_usage_stats` | OAuth (`mcp:read`) / API Key | Inspect active plan, monthly message quota & monthly AI reply quota |
| **Mini-Inbox** | `list_conversations` | OAuth (`mcp:read`) / API Key | List customer threads grouped by phone, unread count & active 24h Meta free-reply window |
| **Mini-Inbox** | `get_conversation_messages` | OAuth (`mcp:read`) / API Key | Read full chronological WhatsApp history (customer, team, AI) for a phone number |
| **Mini-Inbox** | `reply_conversation` | OAuth (`mcp:write`) / API Key | Send a free-text reply strictly inside an active 24h Meta customer-care window |
| **Calendar** | `list_appointments` | OAuth (`mcp:read`) / API Key | List synced Google Calendar / manual appointments, reminders & deposit status |
| **Calendar** | `list_session_packages` | OAuth (`mcp:read`) / API Key | List multi-session client packages (total, used, remaining sessions & expiry) |
| **Broadcast** | `list_campaigns` | OAuth (`mcp:read`) / API Key | List WhatsApp broadcast campaigns with segment, schedule & delivery counts |
| **AI Sales** | `list_sales_leads` | OAuth (`mcp:read`) / API Key | List AI-qualified WhatsApp sales leads (score, interest, budget, city, CRM export status) |
| **Catalog** | `search_product_catalog` | OAuth (`mcp:read`) / API Key | Search synced WooCommerce/Shopify/CSV product catalog by query, SKU, budget & stock |
| **AI Tester** | `simulate_whatsapp_ai_reply` | OAuth (`mcp:read`) / API Key | Live dry-run simulation of the WhatsApp AI Support & Sales Agent with zero external side effects |

---

## REST API Quickstart (Node.js 18+)

```js
const response = await fetch("https://mesajecomenzi.ro/api/v1/messages/send", {
  method: "POST",
  headers: {
    Authorization: `Bearer ${process.env.MESAJECOMENZI_API_KEY}`,
    "Content-Type": "application/json",
  },
  body: JSON.stringify({
    to: "0740 123 456",
    template: "cod_confirmation",
    variables: ["Andrei", "#4821", "289 RON"],
    order_id: "#4821",
    order_value: 289,
  }),
});

console.log(await response.json());
```

## License
MIT (CLI, MCP plugins & SDK examples) / GPLv2+ (WordPress/WooCommerce & OpenCart modules).
