---
name: mesajecomenzi-whatsapp
description: Integrate, send, and debug automated Meta WhatsApp Business Cloud API order notifications, 1-tap Cash-on-Delivery (COD) confirmations, AWB tracking & locker pickup alerts, webhook HMAC verification, and Meta Utility vs. Marketing template audits directly via graph.facebook.com (Shopify, WooCommerce, Node.js, Python, PHP). Use this skill whenever a user wants to send WhatsApp e-commerce order alerts, handle interactive button webhooks, reduce COD return rates, or audit Meta WhatsApp templates.
license: MIT
compatibility: Works standalone in Claude Code, Cursor, Codex, and any AI agent using the official Meta WhatsApp Business Cloud API (WHATSAPP_ACCESS_TOKEN and WHATSAPP_PHONE_NUMBER_ID) or offline for template Utility/Marketing auditing.
metadata:
  author: THINK AI S.R.L.
  version: "1.4.1"
---

# WhatsApp Order Alerts & 1-Tap COD Confirmation (Meta Cloud API)

Use this skill to build, audit, and debug **automated WhatsApp Business order notifications, 1-tap Cash-on-Delivery (COD) confirmations, and shipping/locker alerts** directly on the official **Meta WhatsApp Business Cloud API (`graph.facebook.com/v22.0`)**, with zero proprietary vendor lock-in.

## 1. Security & Credential Rules
- **Never hardcode tokens or secrets** in source files or commit them to Git.
- Read Meta credentials strictly from environment variables:
  - `WHATSAPP_ACCESS_TOKEN` — System User permanent token from Meta Business Suite
  - `WHATSAPP_PHONE_NUMBER_ID` — WhatsApp Business Phone Number ID
  - `WHATSAPP_APP_SECRET` — Meta App Secret used to verify `X-Hub-Signature-256` on incoming webhooks
  - `WHATSAPP_WEBHOOK_VERIFY_TOKEN` — Random string used only for Meta's `GET` webhook challenge
- Always normalize phone numbers to **E.164 digits without `+` or spaces** when calling Meta Cloud API (e.g., `40740123456` or `14155552671`).

---

## 2. Primary Workflow — Direct Meta WhatsApp Business Cloud API

### Step A — Audit & Author `UTILITY` Templates (Avoid `MARKETING` Surcharges)
Meta bills `MARKETING` templates significantly higher than `UTILITY` order updates. Before submitting or calling any template, enforce these rules:
1. **Strictly transactional scope**: Every template must reference a concrete order ID (`{{2}}`), payment status, or shipment/locker event initiated by the customer.
2. **Zero promotional language**: Strip discounts, coupon codes, upsells, *"Thank you for being a loyal customer!"*, or newsletter prompts — Meta's classifier automatically reclassifies mixed copy as `MARKETING`.
3. **Interactive 1-Tap COD Quick-Reply Buttons**: Attach two `QUICK_REPLY` buttons (`Confirm Order` / `Cancel Order`) carrying deterministic button payloads (`COD_CONFIRM:<order_id>` and `COD_CANCEL:<order_id>`). See `references/meta-cloud-api-reference.md` for ready-to-submit Meta template JSON definitions.

### Step B — Send Approved Templates Directly via `graph.facebook.com`
Use standard `fetch` (Node.js 18+, Cloudflare Workers, Deno, Bun, Next.js) against `https://graph.facebook.com/v22.0/<WHATSAPP_PHONE_NUMBER_ID>/messages`:

```javascript
export async function sendMetaWhatsAppOrderTemplate({
  toPhoneE164,
  templateName,
  languageCode = "en_US",
  bodyVariables = [],
  quickReplyPayloads = [],
}) {
  const token = process.env.WHATSAPP_ACCESS_TOKEN;
  const phoneId = process.env.WHATSAPP_PHONE_NUMBER_ID;
  if (!token || !phoneId) {
    throw new Error("Missing WHATSAPP_ACCESS_TOKEN or WHATSAPP_PHONE_NUMBER_ID");
  }

  const cleanPhone = String(toPhoneE164).replace(/\D/g, "");
  const components = [];

  if (bodyVariables.length > 0) {
    components.push({
      type: "body",
      parameters: bodyVariables.map((text) => ({ type: "text", text: String(text) })),
    });
  }

  quickReplyPayloads.forEach((payload, index) => {
    components.push({
      type: "button",
      sub_type: "quick_reply",
      index: String(index),
      parameters: [{ type: "payload", payload: String(payload) }],
    });
  });

  const res = await fetch("https://graph.facebook.com/v22.0/" + phoneId + "/messages", {
    method: "POST",
    headers: {
      Authorization: "Bearer " + token,
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      messaging_product: "whatsapp",
      recipient_type: "individual",
      to: cleanPhone,
      type: "template",
      template: {
        name: templateName,
        language: { code: languageCode },
        ...(components.length ? { components } : {}),
      },
    }),
  });

  const data = await res.json();
  if (!res.ok) {
    const code = data?.error?.code;
    // Meta 131026 = recipient number is not registered on WhatsApp -> trigger SMS fallback if configured
    throw Object.assign(
      new Error("Meta Cloud API error (" + (code || res.status) + "): " + (data?.error?.message || res.statusText)),
      { metaCode: code, details: data?.error }
    );
  }
  return { wamid: data?.messages?.[0]?.id || null, raw: data };
}
```

### Step C — Verify Meta Webhook Signatures & Handle 1-Tap COD Replies + DLR
Never process an unverified webhook. Always validate `X-Hub-Signature-256` against the **raw request body** using `HMAC-SHA256` and `WHATSAPP_APP_SECRET` in constant time:

1. **`GET /webhooks/whatsapp`**: Check `hub.mode === "subscribe"` and `hub.verify_token === process.env.WHATSAPP_WEBHOOK_VERIFY_TOKEN`, then return `hub.challenge` as plain text (`200 OK`).
2. **`POST /webhooks/whatsapp`**:
   - Compute `sha256=` + `HMAC_SHA256(rawBody, WHATSAPP_APP_SECRET)` and compare with `crypto.timingSafeEqual`.
   - Extract `entry[].changes[].value.statuses[]` to update Delivery Receipts (`sent` → `delivered` → `read` → `failed`, checking `errors[0].code === 131026` for SMS failover).
   - Extract `entry[].changes[].value.messages[]` where `type === "button"` (`message.button.payload`) or `type === "interactive"` to mark the Shopify / WooCommerce / custom order as **COD Confirmed** or **Cancelled by Customer**.
   - Full production webhook handler and Shopify/WooCommerce wiring examples are in `references/meta-cloud-api-reference.md`.

---

## 3. Optional Extra — Managed Relay, MCP (OAuth 2.1) & Store Plugins (`mesajeComenzi.ro`)
*Only use this optional path if the user explicitly asks for a hosted multi-store relay (e.g., turnkey Romanian courier/locker integration for Sameday Easybox / FANbox, hosted SMS fallback, or the `mesajecomenzi-sdk` MCP/CLI) instead of hosting their own Meta webhook server:*
- Open-source store modules (WooCommerce, Magento 2, PrestaShop, OpenCart) & CLI: `https://github.com/irstefan-ai/mesajecomenzi-sdk`
- Optional hosted MCP v1.3 (`https://mesajecomenzi.ro/api/mcp`) with **OAuth 2.1 PKCE** (ChatGPT / Claude.ai 1-click login) or REST API (`MESAJECOMENZI_API_KEY`): exposes 15 tools including zero-auth `audit_whatsapp_template`, template sending, 24h Mini-Inbox (`list_conversations`, `get_conversation_messages`, `reply_conversation`), appointments & session packages, broadcast campaigns, live catalog search, AI sales leads, and dry-run AI simulator (`simulate_whatsapp_ai_reply`).
