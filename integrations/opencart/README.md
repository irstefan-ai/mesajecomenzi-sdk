# mesajeComenzi pentru OpenCart 4

Modul OpenCart care trimite automat evenimentele comenzii catre mesajeComenzi (notificari WhatsApp) si aplica
raspunsul clientului (confirmare / anulare) pentru comenzile cu plata ramburs.

## Versiuni suportate
- OpenCart 4.0.2.x si 4.1.x (testat pe structura 4.0.2.3 si 4.1.0.0).
- OpenCart 4.0.0.x - 4.0.1.x ar trebui sa functioneze (separatorul de rute `|` este detectat automat), dar nu este testat.
- PHP 7.4+ (OpenCart 4 cere oricum PHP 8), extensia PHP cURL.
- OpenCart 3.x NU este suportat.

## Instalare
1. Arhiveaza continutul folderului `upload/` (nu folderul in sine) intr-un fisier numit exact
   `mesajecomenzi.ocmod.zip`. La radacina arhivei trebuie sa fie `install.json`, `admin/` si `catalog/`.
2. In admin: **Extensii > Installer** > Upload > alege `mesajecomenzi.ocmod.zip`, apoi apasa **Install** (butonul verde)
   in lista de mai jos.
3. **Extensii > Extensii** > tip **Module** > `mesajeComenzi - Notificari WhatsApp` > **Install** (+), apoi **Edit**.
4. Completeaza setarile, activeaza Status si salveaza. Reincarca pagina pentru a vedea URL-ul de cron.

La instalare modulul:
- creeaza tabelul `DB_PREFIX`+`mesajecomenzi_reply` (raspunsurile ramburs deja procesate);
- inregistreaza evenimentul `mesajecomenzi` pe `catalog/model/checkout/order/addHistory/after` (4.0.x) si
  `catalog/model/checkout/order.addHistory/after` (4.1.x) - doar unul se declanseaza, in functie de versiune;
- inregistreaza un cron OpenCart orar `mesajecomenzi` (rezerva pentru cron-ul de server).

Dupa un upgrade OpenCart (mai ales de la 4.0.0/4.0.1 la 4.0.2+), dezinstaleaza si reinstaleaza modulul din
Extensii > Module ca evenimentele sa fie reinregistrate cu separatorul corect.

## Setari
- **Store ID** si **API Secret**: din dashboard-ul mesajeComenzi (Integrari & API). Secretul nu este afisat inapoi;
  lasa campul gol ca sa-l pastrezi pe cel salvat.
- **Base URL**: implicit `https://mesajecomenzi.ro`.
- **Status initial comenzi ramburs**: statusul in care intra comenzile cu plata ramburs (implicit statusul setat la
  extensia Cash On Delivery). Decizia clientului schimba statusul doar daca comanda este inca in acest status.
- **Status dupa confirmare ramburs** (implicit primul status "Processing") si **Status dupa anulare ramburs**
  (implicit `Canceled`, id 7). Istoricul primeste comentariul "Decizie client prin WhatsApp (mesajeComenzi)." fara
  notificare pe email. Daca clientul anuleaza dupa ce comanda a avansat, statusul nu se schimba; se adauga doar o nota.
- **Statusuri de expediere** (implicit `Shipped`, id 3): trimit evenimentul `order.status_changed`.
- **Nume curier** si **URL urmarire colet** (cu `{awb}`, ex. `https://www.fancourier.ro/awb-tracking/?tracking={awb}`).

## Evenimente trimise
- `order.created` - la plasarea comenzii (primul status diferit de 0 din istoric).
- `order.status_changed` - cand comanda primeste un status de expediere, sau cand se adauga ulterior un comentariu cu
  AWB pe o comanda deja expediata.
- `order.completed` - cand comanda intra intr-un status "Complete" din Setari > Optiuni (`config_complete_status`).

OpenCart nu are camp AWB. Scrie AWB-ul in comentariul istoricului comenzii cand setezi statusul de expediere, de ex.
`AWB 1234567890` sau doar numarul. Modulul cauta in comentariul curent si apoi in ultimele 10 comentarii.

Telefonul trimis este campul `telephone` al comenzii. Plata ramburs este detectata dupa codul extensiei de plata
(`cod` / `cod.cod`) si este trimisa ca `"payment_method": "cod"`.

## Cron (decizii ramburs)
Adauga in cron-ul serverului un apel la fiecare minut. URL-ul exact (cu token) este afisat pe pagina de setari:

```
# OpenCart 4.0.2.x si 4.1.x
https://magazinul-tau.ro/index.php?route=extension/mesajecomenzi/module/mesajecomenzi.cron&token=TOKEN
# OpenCart 4.0.0.x - 4.0.1.x
https://magazinul-tau.ro/index.php?route=extension/mesajecomenzi/module/mesajecomenzi|cron&token=TOKEN
```

`TOKEN` = primele 16 caractere hex din HMAC-SHA256("cron", API Secret). Exemplu crontab:

```
* * * * * curl -fsS "https://magazinul-tau.ro/index.php?route=extension/mesajecomenzi/module/mesajecomenzi.cron&token=TOKEN" >/dev/null 2>&1
```

Raspuns: `{"ok":true,"handled":N}`; token gresit sau modul dezactivat: HTTP 403.

## Depanare
Erorile (HTTP, timeout) sunt scrise discret in **Sistem > Mentenanta > Jurnal erori** cu prefixul `mesajeComenzi:`.
Modulul nu blocheaza niciodata finalizarea comenzii: timeout 8 s, fara redirect-uri, toate erorile sunt prinse.

## Dezinstalare
Extensii > Module > mesajeComenzi > Uninstall sterge evenimentele, cron-ul si tabelul `mesajecomenzi_reply`.
