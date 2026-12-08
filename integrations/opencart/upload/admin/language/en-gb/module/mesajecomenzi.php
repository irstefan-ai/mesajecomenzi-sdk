<?php
// Heading
$_['heading_title']          = 'mesajeComenzi - Notificari WhatsApp';

// Text
$_['text_extension']         = 'Extensii';
$_['text_success']           = 'Setarile mesajeComenzi au fost salvate.';
$_['text_edit']              = 'Setari mesajeComenzi';
$_['text_intro']             = 'Lipeste Store ID si API Secret din dashboard-ul mesajeComenzi (Integrari & API). Modulul trimite automat comenzile noi, expedierile (AWB) si comenzile finalizate catre mesajeComenzi si aplica raspunsul clientului pentru comenzile cu plata ramburs.';
$_['text_secret_saved']      = 'Secret salvat (se termina in %s). Lasa campul gol pentru a-l pastra.';
$_['text_secret_missing']    = 'Niciun secret salvat inca.';
$_['text_cron_help']         = 'Adauga in cron-ul serverului un apel la fiecare minut catre adresa de mai jos (deciziile ramburs primite pe WhatsApp). Modulul inregistreaza si un cron OpenCart orar, ca rezerva.';
$_['text_cron_example']      = 'Exemplu: * * * * * curl -fsS "%s" >/dev/null 2>&1';
$_['text_cron_missing']      = 'Salveaza mai intai Store ID si API Secret, apoi reincarca pagina pentru a vedea adresa cron.';
$_['text_shipped_help']      = 'Cand comanda primeste unul dintre aceste statusuri se trimite evenimentul de expediere (cu AWB, daca este gasit in comentariul istoricului).';
$_['text_complete_help']     = 'Comenzile finalizate sunt detectate dupa statusurile "Complete" din Setari > Optiuni (config_complete_status).';
$_['text_tracking_help']     = 'Ex.: https://www.fancourier.ro/awb-tracking/?tracking={awb} . {awb} este inlocuit cu numarul AWB.';
$_['text_awb_help']          = 'OpenCart nu are un camp AWB. Scrie AWB-ul in comentariul istoricului comenzii (ex.: "AWB 1234567890") cand setezi statusul de expediere.';

// Entry
$_['entry_status']           = 'Status';
$_['entry_store_id']         = 'Store ID';
$_['entry_secret']           = 'API Secret';
$_['entry_base_url']         = 'Base URL';
$_['entry_cod_status']       = 'Status initial comenzi ramburs';
$_['entry_confirmed_status'] = 'Status dupa confirmare ramburs';
$_['entry_cancelled_status'] = 'Status dupa anulare ramburs';
$_['entry_shipped_status']   = 'Statusuri de expediere';
$_['entry_carrier']          = 'Nume curier';
$_['entry_tracking_url']     = 'URL urmarire colet';
$_['entry_cron_url']         = 'URL cron';

// Error
$_['error_permission']       = 'Atentie: nu ai permisiunea sa modifici modulul mesajeComenzi!';
$_['error_store_id']         = 'Store ID este obligatoriu.';
$_['error_secret']           = 'API Secret este obligatoriu.';
$_['error_base_url']         = 'Base URL trebuie sa inceapa cu https:// sau http://.';
$_['error_tracking_url']     = 'URL-ul de urmarire trebuie sa inceapa cu https:// sau http://.';
