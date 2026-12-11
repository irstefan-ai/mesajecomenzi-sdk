# Meta WhatsApp Business Cloud API Reference (Templates, Webhooks & Error Codes)

## 1. Ready-to-Submit Meta `UTILITY` Template Payloads

Create templates via `POST https://graph.facebook.com/v22.0/{WABA_ID}/message_templates`:

### A. 1-Tap Cash-on-Delivery (`cod_order_confirmation`)
```json
{
  "name": "cod_order_confirmation",
  "language": "en_US",
  "category": "UTILITY",
  "components": [
    {
      "type": "BODY",
      "text": "Hello {{1}}, we received your Cash-on-Delivery order {{2}} for {{3}}. Tap below to confirm dispatch or cancel:",
      "example": {
        "body_text": [["Alex", "#4821", "$64.00"]]
      }
    },
    {
      "type": "BUTTONS",
      "buttons": [
        { "type": "QUICK_REPLY", "text": "Confirm order" },
        { "type": "QUICK_REPLY", "text": "Cancel order" }
      ]
    }
  ]
}
```

### B. Shipment / Locker Pickup Alert (`shipment_tracking_update`)
```json
{
  "name": "shipment_tracking_update",
  "language": "en_US",
  "category": "UTILITY",
  "components": [
    {
      "type": "BODY",
      "text": "Hello {{1}}, order {{2}} has shipped via {{3}}. Tracking reference: {{4}}.",
      "example": {
        "body_text": [["Alex", "#4821", "DHL Express", "JD0146000067539062"]]
      }
    }
  ]
}
```

---

## 2. Production Meta Webhook Signature Verification (Node.js / Express / Next.js)

```javascript
import crypto from "node:crypto";

export function verifyMetaWebhookSignature(rawBodyBuffer, signatureHeader, appSecret) {
  if (!signatureHeader || !signatureHeader.startsWith("sha256=") || !appSecret) {
    return false;
  }
  const expected =
    "sha256=" +
    crypto.createHmac("sha256", appSecret).update(rawBodyBuffer).digest("hex");
  const a = Buffer.from(signatureHeader, "utf8");
  const b = Buffer.from(expected, "utf8");
  return a.length === b.length && crypto.timingSafeEqual(a, b);
}

export function parseMetaWebhookEvents(payload) {
  const statuses = [];
  const buttonReplies = [];

  for (const entry of payload?.entry || []) {
    for (const change of entry?.changes || []) {
      const value = change?.value || {};
      for (const st of value.statuses || []) {
        statuses.push({
          wamid: st.id,
          status: st.status, // sent | delivered | read | failed
          recipient: st.recipient_id,
          timestamp: st.timestamp,
          errorCode: st.errors?.[0]?.code || null,
          errorTitle: st.errors?.[0]?.title || null,
        });
      }
      for (const msg of value.messages || []) {
        if (msg.type === "button" && msg.button?.payload) {
          buttonReplies.push({
            from: msg.from,
            wamid: msg.id,
            contextWamid: msg.context?.id || null,
            payload: msg.button.payload, // e.g. COD_CONFIRM:4821
            text: msg.button.text,
          });
        }
      }
    }
  }
  return { statuses, buttonReplies };
}
```

---

## 3. Common Meta Cloud API Error Codes & Automated Remedies

| Meta Error Code | Meaning | Recommended Remediation |
| :--- | :--- | :--- |
| `131026` | Message undeliverable (recipient has no WhatsApp or hasn't accepted terms) | Trigger automatic SMS fallback via Twilio / AWS SNS / regional SMS gateway |
| `132000` | Template parameter count mismatch | Ensure `bodyVariables.length` matches the exact `{{1}}..{{n}}` count in the approved template |
| `132001` | Template does not exist in the specified language | Verify `language.code` (e.g. `en_US` vs `en` vs `ro`) via `GET /{WABA_ID}/message_templates` |
| `131047` | Re-engagement message (>24h since customer's last reply) | Free-form text is blocked outside the 24h customer service window; send an approved `UTILITY` template instead |
| `130429` | Rate limit hit | Retry with exponential backoff + jitter respecting cloud throughput tiers |
