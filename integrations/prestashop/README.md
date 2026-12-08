# Modul PrestaShop mesajeComenzi

Trimite automat evenimentele comenzilor catre mesajeComenzi (confirmare comanda, AWB, livrare) si aplica in magazin
decizia clientului pentru comenzile cu plata ramburs (confirmare sau anulare pe WhatsApp).

## Versiuni suportate
- PrestaShop 1.7.8, 8.x si 9.x
- PHP 7.4 sau mai nou (inclusiv PHP 8.x), cu extensia cURL activa

## Instalare
1. Arhivati folderul `mesajecomenzi` ca `mesajecomenzi.zip` (arhiva trebuie sa contina folderul `mesajecomenzi/` la radacina).
2. In back-office: **Module > Manager module > Incarca un modul** si selectati arhiva.
3. Dupa instalare apasati **Configureaza**.

## Setari
- **Store ID** si **API Secret**: din dashboard-ul mesajeComenzi, sectiunea Integrari & API.
  Secretul salvat nu mai este afisat; lasati campul gol pentru a-l pastra.
- **Base URL**: implicit `https://mesajecomenzi.ro`.
- **Status ramburs confirmat** (implicit „Pregatire in curs”) si **Status ramburs anulat** (implicit „Anulat”).

## Ce trimite modulul
- `order.created` la plasarea comenzii.
- `order.status_changed` cand se adauga numarul de urmarire (AWB) sau comanda trece in „Expediat”
  (cu AWB, link de urmarire din URL-ul transportatorului si numele transportatorului).
- `order.completed` cand comanda trece in „Livrat” (folosit pentru cererea de recenzie).
- Telefonul este luat din adresa de livrare (mobil, altfel fix). Comenzile platite cu modulul `ps_cashondelivery`
  sunt trimise ca `cod`.

## Decizii ramburs
Modulul verifica raspunsurile clientilor cel mult o data pe minut cand un administrator foloseste back-office-ul.
Statusul se schimba doar daca comanda este inca in „Asteptare confirmare plata ramburs” (sau „In asteptare stoc, neplatita”);
altfel se adauga doar un mesaj privat pe comanda. Clientul nu primeste email la aceasta schimbare.

Pentru verificare garantata la fiecare minut, adaugati in cron-ul serverului URL-ul afisat pe pagina de setari:

```
* * * * * curl -s "https://magazinul-tau.ro/index.php?fc=module&module=mesajecomenzi&controller=cron&token=TOKEN" >/dev/null
```

Tokenul este derivat din API Secret (primele 16 caractere hex din HMAC-SHA256("cron", secret)); se schimba cand schimbati secretul.
Daca magazinul este in modul mentenanta, adaugati IP-ul serverului in lista IP-urilor permise.
