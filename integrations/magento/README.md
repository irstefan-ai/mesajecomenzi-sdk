# mesajeComenzi pentru Magento 2

Modulul `MesajeComenzi_Notifications` trimite evenimentele comenzilor catre mesajeComenzi (notificari WhatsApp)
si aplica pe comanda decizia clientului pentru comenzile cu plata ramburs.

## Versiuni suportate
- Magento Open Source / Adobe Commerce 2.4.x
- PHP 7.4, 8.1, 8.2, 8.3

## Instalare
1. Copiati folderul `app/code/MesajeComenzi/Notifications` in radacina Magento, la `app/code/MesajeComenzi/Notifications`
   (arhiva se dezarhiveaza direct in radacina Magento).
2. Din radacina Magento rulati:
   ```bash
   bin/magento module:enable MesajeComenzi_Notifications
   bin/magento setup:upgrade
   bin/magento setup:di:compile        # doar in modul production
   bin/magento cache:flush
   ```

## Setari
Admin: **Stores > Configuration > Sales > mesajeComenzi (WhatsApp)**

- **Activ**: Da
- **Store ID** si **API Secret**: din dashboard-ul mesajeComenzi (Integrari & API). Secretul se salveaza criptat;
  setati-l din admin (nu cu `config:set` in clar).
- **Base URL**: implicit `https://mesajecomenzi.ro`
- **Status comanda ramburs confirmata** (implicit `processing`) si **Status comanda ramburs anulata** (implicit `canceled`;
  cu `canceled` comanda se anuleaza standard si stocul este returnat).

Setarile pot fi diferite pe website / store view; un poll se face o singura data pentru fiecare cont mesajeComenzi.

## Evenimente trimise
- `order.created` la plasarea comenzii
- `order.status_changed` cand se adauga un numar de urmarire (AWB) pe o livrare, cu AWB si curier
- `order.completed` cand comanda ajunge in starea `complete`

Plata ramburs = metoda Magento `cashondelivery` (trimisa ca `"payment_method": "cod"`).

## Confirmare ramburs (cron)
Modulul verifica raspunsurile clientilor la fiecare minut prin cron-ul Magento (job `mesajecomenzi_poll_cod`,
grupul `default`). Cron-ul Magento trebuie sa ruleze:
```
* * * * * php /cale/catre/magento/bin/magento cron:run
```
Daca nu folositi cron-ul Magento, apelati la fiecare minut URL-ul afisat in pagina de setari:
```
https://magazinul-dvs.ro/mesajecomenzi/cron/poll?token=<token>
```
Tokenul este primele 16 caractere hex din HMAC-SHA256("cron", API Secret).

Decizia se aplica doar daca comanda este inca noua / in asteptare plata; altfel se adauga doar o nota in istoric.
Fiecare raspuns procesat este marcat in istoricul comenzii cu `mesajeComenzi:<id raspuns>`, ca sa nu fie aplicat de doua ori.
Clientul nu primeste email la aceste schimbari.

## Dezinstalare
```bash
bin/magento module:disable MesajeComenzi_Notifications
bin/magento cache:flush
```
apoi stergeti folderul `app/code/MesajeComenzi/Notifications`.
