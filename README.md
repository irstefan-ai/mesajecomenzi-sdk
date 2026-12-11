# mesajeComenzi.ro — Official CLI, MCP Server & E-Commerce Integrations

Official open-source developer tools and store modules for **[mesajeComenzi.ro](https://mesajecomenzi.ro)** — automated Meta WhatsApp Business Cloud API notifications for online stores (**WooCommerce**, **Shopify**, **Gomag**, **Magento 2**, **PrestaShop**, **OpenCart**, and **REST API**).

- **1-Tap COD Confirmation & Scut Ramburs** (COD risk score, Blacklist/Whitelist, +2h auto-reminder, +24h expiry, COD-to-Prepaid card link & WhatsApp address correction)
- **Automated AWB & Locker Notifications** (`awb_generated` + `locker_arrived` for Sameday Easybox, FAN Courier / FANbox, Cargus, DPD, GLS)
- **24/7 Free WISMO Auto-Responder** (*"Unde este comanda mea?"* inside the free 24h Meta window)
- **Automatic SMS Fallback (`131026`)** via SMSO.ro / SendSMS.ro / Webhook when a phone has no WhatsApp
- **Utility vs. Marketing Classifier + AI Rewriter + Quiet Hours (21:00–09:00) & STOP Opt-Out**

## Official Links
- Website: https://mesajecomenzi.ro
- REST API, SDKs & MCP Documentation: https://mesajecomenzi.ro/docs
- OpenAPI 3.1 Specification: https://mesajecomenzi.ro/openapi.json
- Free WhatsApp Template Classifier (Utility vs. Marketing): https://mesajecomenzi.ro/verificator-sabloane-whatsapp
- Official MCP Server Endpoint: `https://mesajecomenzi.ro/api/mcp`

---

## Repository Contents

| Directory | Platform / Tool | Description |
| --- | --- | --- |
| [`cli/`](./cli) | Node.js CLI (`mesajecomenzi`) | Command-line tool to inspect templates, check DLR message logs, and trigger approved WhatsApp templates |
| [`skills/mesajecomenzi-whatsapp/`](./skills/mesajecomenzi-whatsapp) | Agent Skill (`SKILL.md`) | Portable AI agent skill for Claude Code, Cursor, Codex, and Agensi.io (`npx skills add irstefan-ai/mesajecomenzi-sdk`) |
| [`integrations/woocommerce/`](./integrations/woocommerce) | WooCommerce (WordPress) | Single-file PHP plugin with CurieRO / Sameday / FAN AWB extraction and COD status callback |
| [`integrations/magento/`](./integrations/magento) | Magento 2 / Adobe Commerce | Observer + Cron module (`MesajeComenzi_Notifications`) |
| [`integrations/prestashop/`](./integrations/prestashop) | PrestaShop 1.7 / 8 | Native PrestaShop order & tracking webhook module |
| [`integrations/opencart/`](./integrations/opencart) | OpenCart 3 / 4 | OCMOD / Extension module for order & shipping notifications |

---

## MCP Server & AI Agent Plugins (Claude / Gemini / OpenAI Codex / Cursor)

### One-Command Installation
- **Google Gemini CLI (Official Extensions Gallery):**
  ```bash
  gemini extensions install https://github.com/irstefan-ai/mesajecomenzi-sdk
  ```
- **Anthropic Claude Code:**
  ```bash
  /plugin marketplace add irstefan-ai/mesajecomenzi-sdk
  ```
- **OpenAI Codex CLI:**
  ```bash
  codex plugin marketplace add irstefan-ai/mesajecomenzi-sdk
  ```
- **Universal Agent Skills (`skills.sh` / Cursor / Windsurf / Antigravity):**
  ```bash
  npx skills add irstefan-ai/mesajecomenzi-sdk
  ```

### Direct `mcp.json` Configuration

Add to your `mcp.json`:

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

Available MCP tools:
- `send_whatsapp_template` — send an approved WhatsApp Business template
- `list_templates` — list templates with Meta approval status and category
- `list_message_logs` — filter delivery/read receipts (`sent` / `delivered` / `read` / `failed`)
- `get_message_status` — inspect full delivery timeline and interactive COD reply
- `get_usage_stats` — inspect active plan and monthly message usage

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
MIT (CLI & SDK examples) / GPLv2+ (WordPress/WooCommerce & OpenCart modules).
