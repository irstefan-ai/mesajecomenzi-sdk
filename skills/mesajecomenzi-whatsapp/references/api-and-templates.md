# mesajeComenzi REST API v1 & Standard E-Commerce Templates

Base URL: `https://mesajecomenzi.ro`  
OpenAPI 3.1 Spec: `https://mesajecomenzi.ro/openapi.json`  
Authentication: `Authorization: Bearer wf_live_<YOUR_API_KEY>`

---

## 1. Endpoints

### `GET /api/v1/account`
Returns the authenticated organization, active plan, monthly message limit, current month usage, and WhatsApp Business connection status.

### `GET /api/v1/templates`
Lists all WhatsApp templates configured for the organization:
- `name`: technical slug (e.g. `cod_confirmation`, `order_confirmation`, `awb_generated`, `locker_arrived`, `review_request`)
- `category`: `UTILITY` or `MARKETING`
- `language`: Meta locale code (default `ro`, or `en_US`)
- `status`: `APPROVED`, `PENDING`, `REJECTED`
- `body`: template body with `{{1}}`, `{{2}}`, ... placeholders

### `POST /api/v1/messages/send`
Sends an approved WhatsApp Business template.

Request JSON:
```json
{
  "to": "+40740123456",
  "template": "cod_confirmation",
  "language": "ro",
  "variables": ["Andrei", "#4821", "289 RON"],
  "name": "Andrei Popescu",
  "order_id": "#4821",
  "order_value": 289
}
```

Response JSON (`200 OK`):
```json
{
  "ok": true,
  "message_id": "msg_01J...",
  "meta_message_id": "wamid.HBgM...",
  "status": "sent"
}
```

### `GET /api/v1/messages`
Query parameters:
- `status`: `queued` | `sent` | `delivered` | `read` | `failed`
- `phone`: partial or full phone filter
- `order_id`: store order number filter (e.g. `4821`)
- `limit`: `1` to `50` (default `20`)

### `GET /api/v1/messages/:id`
Returns full delivery receipt timestamps (`sent_at`, `delivered_at`, `read_at`), `interactive_reply` (`confirmed`, `cancelled`, `none`), `error_message`, and the event `timeline`.

---

## 2. Recommended Utility Templates for E-Commerce

| Template Slug | Trigger Event | Variables (`{{1}}`, `{{2}}`, `{{3}}`) | Interactive Buttons / Notes |
| :--- | :--- | :--- | :--- |
| `cod_confirmation` | New Cash-on-Delivery order placed | `{{1}}` Customer name, `{{2}}` Order ID, `{{3}}` Order total | `Confirm comanda` / `Anulează` (+2h auto-reminder & COD-to-card option) |
| `order_confirmation` | Prepaid card order placed | `{{1}}` Customer name, `{{2}}` Order ID, `{{3}}` Order total | Pure `UTILITY` receipt |
| `awb_generated` | Courier AWB created (FAN, Sameday, Cargus, DPD, GLS) | `{{1}}` Customer name, `{{2}}` Order ID, `{{3}}` Courier + AWB link | Reduces WISMO support tickets |
| `locker_arrived` | Parcel delivered to Easybox / FANbox / Ship & Go | `{{1}}` Customer name, `{{2}}` Locker name, `{{3}}` Pickup deadline / PIN note | Prevents uncollected locker returns |

---

## 3. Troubleshooting Common Errors
- **`401 Unauthorized`**: Missing or revoked `wf_live_...` API key.
- **`403 Subscription inactive / limit reached`**: Organization exceeded monthly plan quota; check `GET /api/v1/account`.
- **Meta Error `131026`**: Recipient phone number is not registered on WhatsApp. Enable **Fallback SMS** in `Dashboard → Setări` (SMSO.ro / SendSMS.ro / custom webhook) for automatic SMS failover.
- **Meta Error `132000`**: Number of `variables` passed in the API call does not match the `{{n}}` placeholders in the approved Meta template.
