=== mesajeComenzi WhatsApp Notifications ===
Contributors: mesajecomenzi
Tags: woocommerce, whatsapp, notifications, cod, awb, romania, sameday, fancourier
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Trimite automat notificări WhatsApp Business din WooCommerce: confirmare comandă, confirmare ramburs cu 1 tap (callback automat) și AWB Sameday, FAN Courier, Cargus, DPD.

== Description ==

**mesajeComenzi.ro** conectează magazinul tău WooCommerce la WhatsApp Business Cloud API oficial (Meta) în sub 5 minute, fără a scrie cod.

Funcționalități incluse:
* **Confirmare comenzi ramburs (COD) cu 1 tap:** clientul apasă Confirmă sau Anulează pe WhatsApp, iar pluginul actualizează automat statusul comenzii în WooCommerce (`processing` / `cancelled`) și adaugă nota în comandă.
* **Notificări automate AWB:** extrage automat AWB-ul generat de CurieRO, Sameday, FAN Courier, Cargus, DPD, GLS sau WooCommerce Shipment Tracking.
* **Webhook-uri semnate HMAC-SHA256** și verificare în timp constant (`hash_equals`).
* **Clasificator UTILITY vs. MARKETING** cu rescriere AI în platforma mesajeComenzi.ro.

Mai multe detalii și documentație API/MCP: https://mesajecomenzi.ro/docs

== Installation ==

1. Încarcă fișierul `mesajecomenzi-woocommerce.php` în `/wp-content/plugins/` și activează pluginul din WordPress Admin.
2. Creează cont gratuit pe https://mesajecomenzi.ro/register și conectează magazinul WooCommerce în pagina *Integrări & API*.
3. Copiază **Store ID** și **Webhook Secret** în WordPress → *mesajeComenzi* și salvează.
4. (Opțional, pentru confirmare ramburs 1 tap) Copiază **Callback URL** din pagina de setări a pluginului în dashboard-ul mesajeComenzi.ro.

== Changelog ==

= 1.1.0 =
* Base URL precompletat implicit cu https://mesajecomenzi.ro.
* Suport nativ AWB pentru CurieRO, Sameday, FAN Courier, Cargus, DPD și GLS.
* Adăugat endpoint REST `/wp-json/mesajecomenzi/v1/order-reply` pentru actualizarea automată a statusului comenzii la răspunsul clientului pe WhatsApp.

= 1.0.0 =
* Versiunea inițială cu trimitere evenimente comandă semnate HMAC-SHA256.
