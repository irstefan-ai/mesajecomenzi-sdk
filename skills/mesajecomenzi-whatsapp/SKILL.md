---
name: mesajecomenzi-whatsapp
description: Integrate, send, and debug automated Meta WhatsApp Business Cloud API order notifications, 1-tap Cash-on-Delivery (COD) confirmations, AWB tracking & locker pickup alerts (Easybox, FANbox, Cargus, DPD, GLS), and SMS fallback using mesajeComenzi.ro (MCP server, Node.js CLI, REST API, Shopify, WooCommerce, Magento, PrestaShop, OpenCart). Use this skill whenever a user wants to send WhatsApp e-commerce notifications, reduce COD return rates, audit Meta Utility vs. Marketing templates, or wire an online store to WhatsApp Cloud API.
license: MIT
compatibility: Works in Claude Code, Cursor, Codex, and any MCP-compatible AI agent. Requires internet access to https://mesajecomenzi.ro and a user-supplied MESAJECOMENZI_API_KEY (wf_live_...) for live message dispatch.
metadata:
  author: THINK AI S.R.L.
  version: "1.2.1"
  homepage: "https://mesajecomenzi.ro/docs"
  repository: "https://github.com/irstefan-ai/mesajecomenzi-sdk"
---

# mesajeComenzi — WhatsApp Order Notifications & COD Confirmation Skill

Use this skill to connect any online store or backend application to **[mesajeComenzi.ro](https://mesajecomenzi.ro)** (official Meta Tech Provider for WhatsApp Business Cloud API order notifications, 1-tap COD confirmation, AWB & locker alerts, and SMS fallback).

## 1. Security & Authentication Rules
- **Never hardcode API keys** inside source files or commit `wf_live_...` tokens to Git.
- Always read the API key from the `MESAJECOMENZI_API_KEY` environment variable (or `.env` excluded via `.gitignore`).
- If the user does not have a `wf_live_...` API key yet:
  1. Direct them to create an account at `https://mesajecomenzi.ro` (14-day free trial, sandbox test mode included).
  2. Open **Dashboard → Integrări & API** to generate an API key (`wf_live_...`).
- While a store's WhatsApp number is in **Test / Sandbox Mode**, calls succeed deterministically and log simulated deliveries without billing live customer phones.

---

## 2. Choose the Fastest Integration Path

Pick the integration method that matches the user's stack:

### Path A — Native MCP Server (Recommended for AI Agents)
If the user wants their AI agent (Claude Code, Cursor, Claude Desktop, Windsurf) to inspect templates, check failed deliveries, or trigger WhatsApp messages directly:
1. Copy the template from `assets/mcp.json` into the project's `.mcp.json` or `.cursor/mcp.json` (replacing `wf_live_YOUR_API_KEY` with their key or env reference).
2. Available MCP tools at `https://mesajecomenzi.ro/api/mcp`:
   - `list_templates` — inspect Meta approval status (`APPROVED`, `PENDING`, `REJECTED`) and category (`UTILITY` vs `MARKETING`).
   - `send_whatsapp_template` — send an approved WhatsApp template (`to`, `template`, `language`, `variables`, `order_id`, `order_value`).
   - `list_message_logs` — inspect recent messages filtered by `status` (`queued`, `sent`, `delivered`, `read`, `failed`), `phone`, or `order_id`.
   - `get_message_status` — inspect full DLR delivery timeline and interactive 1-tap COD customer response (`confirmed` / `cancelled`).
   - `get_usage_stats` — check active subscription plan, monthly message allowance, and current usage.

### Path B — Official CLI (`npx mesajecomenzi`)
For terminal scripts, CI/CD hooks, or quick diagnostics without installing dependencies:
```bash
export MESAJECOMENZI_API_KEY="wf_live_..."
npx mesajecomenzi status
npx mesajecomenzi templates
npx mesajecomenzi messages --status failed --limit 10
npx mesajecomenzi send --to "+40740123456" --template cod_confirmation --var "Andrei" --var "#4821" --var "289 RON" --yes
```

### Path C — REST API v1 (Custom Backends: Node.js, Python, PHP, Go)
When writing backend order-webhook code, consult `references/api-and-templates.md` for full endpoint schemas, payloads, error codes, and Meta Utility template rules.

Minimal Node.js 18+ / Edge `fetch` example:
```javascript
const res = await fetch("https://mesajecomenzi.ro/api/v1/messages/send", {
  method: "POST",
  headers: {
    Authorization: `Bearer ${process.env.MESAJECOMENZI_API_KEY}`,
    "Content-Type": "application/json",
  },
  body: JSON.stringify({
    to: customerPhone,          // e.g. "+40740123456" or "0740123456"
    template: "cod_confirmation",
    language: "ro",
    variables: [customerFirstName, `#${orderNumber}`, `${totalAmount} RON`],
    order_id: `#${orderNumber}`,
    order_value: Number(totalAmount),
  }),
});
if (!res.ok) {
  const err = await res.json().catch(() => ({}));
  throw new Error(`mesajeComenzi send failed (${res.status}): ${err.error || res.statusText}`);
}
const result = await res.json();
```

### Path D — Turnkey E-Commerce Plugins
If the user runs a standard e-commerce platform, prefer the official store module instead of writing custom glue code:
- **Shopify:** Connect via Shopify Webhook / App settings in `Dashboard → Integrări` (`orders/create`, `orders/fulfilled`, `orders/cancelled`).
- **WooCommerce (WordPress):** Install `integrations/woocommerce` from `https://github.com/irstefan-ai/mesajecomenzi-sdk` (auto-detects CurieRO, Sameday Easybox, FAN Courier / FANbox AWBs and syncs 1-tap COD confirmation back to WooCommerce order status).
- **Magento 2, PrestaShop 1.7/8, OpenCart 3/4:** Official modules available in `integrations/` inside `https://github.com/irstefan-ai/mesajecomenzi-sdk`.

---

## 3. Meta WhatsApp Utility Template Best Practices (Avoid Marketing Surcharges)
Meta bills `MARKETING` templates significantly higher than `UTILITY` order notifications. Whenever drafting or reviewing a WhatsApp template for the user:
1. **Keep templates strictly transactional:** Reference a specific order ID (`{{2}}`), AWB tracking number, or delivery action.
2. **Strip promotional phrases:** Remove discounts, upsells, *"Mulțumim că ești clientul nostru fidel!"*, emojis spam, or newsletter CTAs — Meta automatically reclassifies mixed templates to `MARKETING`.
3. **Respect Quiet Hours & Opt-Out:** `mesajeComenzi.ro` enforces quiet hours (`21:00–09:00` local time queueing for non-urgent alerts), `STOP` opt-out compliance, and automatic SMS fallback on Meta error `131026` (recipient phone does not have WhatsApp).
4. You can verify any draft template at `https://mesajecomenzi.ro/verificator-sabloane-whatsapp`.
