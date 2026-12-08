<?php
/**
 * mesajeComenzi - notificari WhatsApp pentru comenzi PrestaShop.
 *
 * Compatible with PrestaShop 1.7.8, 8.x and 9.x (PHP 7.4+).
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Mesajecomenzi extends Module
{
    const CFG_STORE_ID = 'MESAJECOMENZI_STORE_ID';
    const CFG_SECRET = 'MESAJECOMENZI_SECRET';
    const CFG_BASE_URL = 'MESAJECOMENZI_BASE_URL';
    const CFG_COD_CONFIRMED = 'MESAJECOMENZI_COD_CONFIRMED';
    const CFG_COD_CANCELLED = 'MESAJECOMENZI_COD_CANCELLED';
    const CFG_LAST_POLL = 'MESAJECOMENZI_LAST_POLL';

    const DEFAULT_BASE_URL = 'https://mesajecomenzi.ro';
    const REPLY_TABLE = 'mesajecomenzi_reply';
    const POLL_INTERVAL = 60;
    const HISTORY_COMMENT = 'Decizie client prin WhatsApp (mesajeComenzi).';

    /** @var string[] Core cash-on-delivery payment modules. */
    private static $codModules = array('ps_cashondelivery', 'cashondelivery');

    public function __construct()
    {
        $this->name = 'mesajecomenzi';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'mesajeComenzi.ro';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.8.0', 'max' => '9.99.99');

        parent::__construct();

        $this->displayName = $this->l('mesajeComenzi - Notificari WhatsApp');
        $this->description = $this->l('Trimite evenimentele comenzilor catre mesajeComenzi si aplica deciziile clientilor pentru comenzile ramburs.');
        $this->confirmUninstall = $this->l('Sigur dezinstalati modulul mesajeComenzi?');
    }

    /* ------------------------------------------------------------------ */
    /* Install / uninstall                                                 */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        return parent::install()
            && $this->installDb()
            && $this->registerHook(array(
                'actionValidateOrder',
                'actionOrderStatusPostUpdate',
                'actionAdminOrdersTrackingNumberUpdate',
                'actionAdminControllerSetMedia',
            ))
            && Configuration::updateValue(self::CFG_BASE_URL, self::DEFAULT_BASE_URL)
            && Configuration::updateValue(self::CFG_COD_CONFIRMED, (int) Configuration::get('PS_OS_PREPARATION'))
            && Configuration::updateValue(self::CFG_COD_CANCELLED, (int) Configuration::get('PS_OS_CANCELED'))
            && Configuration::updateGlobalValue(self::CFG_LAST_POLL, 0);
    }

    public function uninstall()
    {
        $keys = array(
            self::CFG_STORE_ID,
            self::CFG_SECRET,
            self::CFG_BASE_URL,
            self::CFG_COD_CONFIRMED,
            self::CFG_COD_CANCELLED,
            self::CFG_LAST_POLL,
        );
        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }

        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::REPLY_TABLE . '`')
            && parent::uninstall();
    }

    private function installDb()
    {
        // Handled COD reply ids; the primary key doubles as an atomic claim between concurrent polls.
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::REPLY_TABLE . '` (
            `id_reply` VARCHAR(64) NOT NULL,
            `id_order` INT(10) UNSIGNED NOT NULL,
            `decision` VARCHAR(16) NOT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_reply`),
            KEY `id_order` (`id_order`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';

        return Db::getInstance()->execute($sql);
    }

    /* ------------------------------------------------------------------ */
    /* Settings page                                                       */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitMesajecomenzi')) {
            $output .= $this->processSettings();
        }

        return $output . $this->renderCronInfo() . $this->renderForm();
    }

    private function processSettings()
    {
        $errors = array();

        $storeId = trim((string) Tools::getValue(self::CFG_STORE_ID));
        $secret = trim((string) Tools::getValue(self::CFG_SECRET));
        $baseUrl = rtrim(trim((string) Tools::getValue(self::CFG_BASE_URL)), '/');
        $confirmed = (int) Tools::getValue(self::CFG_COD_CONFIRMED);
        $cancelled = (int) Tools::getValue(self::CFG_COD_CANCELLED);

        if (!preg_match('/^[A-Za-z0-9_.:-]{1,128}$/', $storeId)) {
            $errors[] = $this->l('Store ID lipseste sau contine caractere invalide.');
        }

        if ($secret === '' && (string) Configuration::get(self::CFG_SECRET) === '') {
            $errors[] = $this->l('API Secret este obligatoriu.');
        } elseif ($secret !== '' && (strlen($secret) > 255 || preg_match('/\s/', $secret))) {
            $errors[] = $this->l('API Secret este invalid.');
        }

        if ($baseUrl === '') {
            $baseUrl = self::DEFAULT_BASE_URL;
        }
        $scheme = strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME));
        if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !in_array($scheme, array('http', 'https'), true)) {
            $errors[] = $this->l('Base URL trebuie sa fie o adresa http(s) valida.');
        }

        if (!Validate::isLoadedObject(new OrderState($confirmed))) {
            $errors[] = $this->l('Statusul pentru ramburs confirmat este invalid.');
        }
        if (!Validate::isLoadedObject(new OrderState($cancelled))) {
            $errors[] = $this->l('Statusul pentru ramburs anulat este invalid.');
        }

        if ($errors) {
            $escaped = array();
            foreach ($errors as $error) {
                $escaped[] = $this->esc($error);
            }

            return $this->displayError(implode('<br>', $escaped));
        }

        Configuration::updateValue(self::CFG_STORE_ID, $storeId);
        if ($secret !== '') {
            Configuration::updateValue(self::CFG_SECRET, $secret);
        }
        Configuration::updateValue(self::CFG_BASE_URL, $baseUrl);
        Configuration::updateValue(self::CFG_COD_CONFIRMED, $confirmed);
        Configuration::updateValue(self::CFG_COD_CANCELLED, $cancelled);

        return $this->displayConfirmation($this->l('Setarile au fost salvate.'));
    }

    private function renderCronInfo()
    {
        $html = '<div class="alert alert-info">'
            . $this->esc($this->l('Lipiti Store ID si API Secret din dashboard-ul mesajeComenzi (Integrari & API).'))
            . '<br>'
            . $this->esc($this->l('Deciziile clientilor pentru comenzile ramburs se verifica automat cel mult o data pe minut cand un administrator foloseste back-office-ul.'));

        if ($this->getCronToken() !== '') {
            $url = $this->context->link->getModuleLink($this->name, 'cron', array('token' => $this->getCronToken()), true);
            $html .= '<br>'
                . $this->esc($this->l('Pentru verificare garantata la fiecare minut, adaugati in cron-ul serverului:'))
                . '<br><code>* * * * * curl -s "' . $this->esc($url) . '" &gt;/dev/null</code>';
        }

        return $html . '</div>';
    }

    private function renderForm()
    {
        $idLang = (int) $this->context->language->id;
        $states = OrderState::getOrderStates($idLang);

        $secret = (string) Configuration::get(self::CFG_SECRET);
        $secretDesc = $this->l('Lasati gol pentru a pastra secretul salvat.');
        if ($secret !== '') {
            // Only reveal the last 4 alphanumeric characters.
            $tail = substr(preg_replace('/[^A-Za-z0-9]/', '', $secret), -4);
            $secretDesc = $this->l('Secret salvat:') . ' ****' . $tail . '. ' . $secretDesc;
        }

        $form = array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Setari mesajeComenzi'),
                    'icon' => 'icon-cogs',
                ),
                'input' => array(
                    array(
                        'type' => 'text',
                        'label' => $this->l('Store ID'),
                        'name' => self::CFG_STORE_ID,
                        'required' => true,
                    ),
                    array(
                        'type' => 'text',
                        'label' => $this->l('API Secret'),
                        'name' => self::CFG_SECRET,
                        'desc' => $secretDesc,
                        'required' => true,
                    ),
                    array(
                        'type' => 'text',
                        'label' => $this->l('Base URL'),
                        'name' => self::CFG_BASE_URL,
                        'desc' => $this->l('Implicit:') . ' ' . self::DEFAULT_BASE_URL,
                        'required' => true,
                    ),
                    array(
                        'type' => 'select',
                        'label' => $this->l('Status ramburs confirmat'),
                        'name' => self::CFG_COD_CONFIRMED,
                        'desc' => $this->l('Statusul setat cand clientul confirma comanda ramburs pe WhatsApp.'),
                        'options' => array('query' => $states, 'id' => 'id_order_state', 'name' => 'name'),
                    ),
                    array(
                        'type' => 'select',
                        'label' => $this->l('Status ramburs anulat'),
                        'name' => self::CFG_COD_CANCELLED,
                        'desc' => $this->l('Statusul setat cand clientul anuleaza comanda ramburs pe WhatsApp.'),
                        'options' => array('query' => $states, 'id' => 'id_order_state', 'name' => 'name'),
                    ),
                ),
                'submit' => array(
                    'title' => $this->l('Salveaza'),
                ),
            ),
        );

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = $this->table;
        $helper->identifier = $this->identifier;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&' . http_build_query(array('configure' => $this->name));
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->show_toolbar = false;
        $helper->submit_action = 'submitMesajecomenzi';
        $helper->fields_value = array(
            self::CFG_STORE_ID => (string) Tools::getValue(self::CFG_STORE_ID, Configuration::get(self::CFG_STORE_ID)),
            self::CFG_SECRET => '',
            self::CFG_BASE_URL => (string) Tools::getValue(self::CFG_BASE_URL, Configuration::get(self::CFG_BASE_URL) ?: self::DEFAULT_BASE_URL),
            self::CFG_COD_CONFIRMED => (int) Tools::getValue(self::CFG_COD_CONFIRMED, Configuration::get(self::CFG_COD_CONFIRMED)),
            self::CFG_COD_CANCELLED => (int) Tools::getValue(self::CFG_COD_CANCELLED, Configuration::get(self::CFG_COD_CANCELLED)),
        );

        return $helper->generateForm(array($form));
    }

    /* ------------------------------------------------------------------ */
    /* Hooks                                                               */
    /* ------------------------------------------------------------------ */

    public function hookActionValidateOrder($params)
    {
        try {
            if (!isset($params['order']) || !($params['order'] instanceof Order) || !$this->isConfigured()) {
                return;
            }
            $order = $params['order'];
            $stateId = (isset($params['orderStatus']) && $params['orderStatus'] instanceof OrderState)
                ? (int) $params['orderStatus']->id
                : (int) $order->current_state;
            $this->callService($this->buildOrderPayload($order, 'order.created', $stateId, false));
        } catch (\Throwable $e) {
            $this->logError('actionValidateOrder: ' . $e->getMessage());
        }
    }

    public function hookActionOrderStatusPostUpdate($params)
    {
        try {
            if (empty($params['newOrderStatus']) || empty($params['id_order']) || !$this->isConfigured()) {
                return;
            }
            $newStateId = (int) $params['newOrderStatus']->id;
            if ($newStateId === (int) Configuration::get('PS_OS_DELIVERED')) {
                $event = 'order.completed';
            } elseif ($newStateId === (int) Configuration::get('PS_OS_SHIPPING')) {
                $event = 'order.status_changed';
            } else {
                return;
            }
            $order = new Order((int) $params['id_order']);
            if (!Validate::isLoadedObject($order)) {
                return;
            }
            $this->callService($this->buildOrderPayload($order, $event, $newStateId, $event === 'order.status_changed'));
        } catch (\Throwable $e) {
            $this->logError('actionOrderStatusPostUpdate: ' . $e->getMessage());
        }
    }

    public function hookActionAdminOrdersTrackingNumberUpdate($params)
    {
        try {
            if (empty($params['order']) || !$this->isConfigured()) {
                return;
            }
            // Reload so the freshly saved tracking number is used.
            $order = new Order((int) $params['order']->id);
            if (!Validate::isLoadedObject($order)) {
                return;
            }
            $this->callService($this->buildOrderPayload($order, 'order.status_changed', (int) $order->getCurrentState(), true));
        } catch (\Throwable $e) {
            $this->logError('actionAdminOrdersTrackingNumberUpdate: ' . $e->getMessage());
        }
    }

    /**
     * Lazy COD poll (at most once per minute) so the module works without a server cron.
     */
    public function hookActionAdminControllerSetMedia($params)
    {
        try {
            if (!$this->isConfigured()) {
                return;
            }
            $last = (int) Configuration::getGlobalValue(self::CFG_LAST_POLL);
            if (time() - $last < self::POLL_INTERVAL) {
                return;
            }
            $this->runCodPoll();
        } catch (\Throwable $e) {
            $this->logError('lazy poll: ' . $e->getMessage());
        }
    }

    /* ------------------------------------------------------------------ */
    /* COD poll                                                            */
    /* ------------------------------------------------------------------ */

    public function getCronToken()
    {
        $secret = (string) Configuration::get(self::CFG_SECRET);
        if ($secret === '') {
            return '';
        }

        return substr(hash_hmac('sha256', 'cron', $secret), 0, 16);
    }

    /**
     * @return array{replies:int, acknowledged:int}
     */
    public function runCodPoll()
    {
        $result = array('replies' => 0, 'acknowledged' => 0);
        if (!$this->isConfigured()) {
            return $result;
        }
        // Stamp before calling out so concurrent admin requests do not poll twice.
        Configuration::updateGlobalValue(self::CFG_LAST_POLL, time());

        $response = $this->callService(array('event' => 'cod.results'));
        if (!is_array($response) || empty($response['replies']) || !is_array($response['replies'])) {
            return $result;
        }

        $ack = array();
        foreach ($response['replies'] as $reply) {
            if (!is_array($reply) || !isset($reply['id'], $reply['order_id'])) {
                continue;
            }
            $replyId = (string) $reply['id'];
            if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $replyId)) {
                continue;
            }
            ++$result['replies'];
            try {
                if ($this->handleCodReply($replyId, $reply)) {
                    $ack[] = $replyId;
                }
            } catch (\Throwable $e) {
                $this->releaseReply($replyId);
                $this->logError('COD reply ' . $replyId . ': ' . $e->getMessage());
            }
        }

        if ($ack) {
            $ack = array_values(array_unique($ack));
            $this->callService(array('event' => 'cod.acknowledged', 'ids' => $ack));
            $result['acknowledged'] = count($ack);
        }

        return $result;
    }

    /**
     * @return bool true when the reply should be acknowledged
     */
    private function handleCodReply($replyId, array $reply)
    {
        $orderIdRaw = (string) $reply['order_id'];
        $decision = isset($reply['decision']) ? (string) $reply['decision'] : '';
        if (!ctype_digit($orderIdRaw) || !in_array($decision, array('confirmed', 'cancelled'), true)) {
            return true;
        }

        $order = new Order((int) $orderIdRaw);
        if (!Validate::isLoadedObject($order) || !$this->isCodOrder($order)) {
            return true;
        }

        // Atomic claim: if the id is already stored, it was handled earlier (or by a concurrent poll).
        if (!$this->claimReply($replyId, (int) $order->id, $decision)) {
            return true;
        }

        $confirmedState = (int) Configuration::get(self::CFG_COD_CONFIRMED);
        $cancelledState = (int) Configuration::get(self::CFG_COD_CANCELLED);
        $target = $decision === 'confirmed' ? $confirmedState : $cancelledState;
        $current = (int) $order->getCurrentState();

        if ($target <= 0 || $current === $target) {
            return true;
        }

        if (in_array($current, $this->awaitingStates(), true)) {
            $history = new OrderHistory();
            $history->id_order = (int) $order->id;
            $history->id_employee = 0;
            $history->changeIdOrderState($target, $order);
            // add() (not addWithemail()) so the customer gets no email.
            if (!$history->add()) {
                $this->releaseReply($replyId);

                return false;
            }
            $this->addPrivateNote($order, self::HISTORY_COMMENT . ' '
                . ($decision === 'confirmed' ? 'Comanda confirmata.' : 'Comanda anulata.'));

            return true;
        }

        if ($decision === 'cancelled' && $current === $confirmedState) {
            $this->addPrivateNote($order, 'Clientul a cerut anularea pe WhatsApp. Verificati expedierea sau plata. (mesajeComenzi)');
        } else {
            $this->addPrivateNote($order, self::HISTORY_COMMENT . ' Decizie: '
                . ($decision === 'confirmed' ? 'confirmata' : 'anulata')
                . '. Statusul nu a fost schimbat deoarece comanda nu mai era in asteptare.');
        }

        return true;
    }

    /**
     * States in which a COD order still waits for the customer's decision.
     *
     * @return int[]
     */
    private function awaitingStates()
    {
        $states = array(
            (int) Configuration::get('PS_OS_COD_VALIDATION'),
            (int) Configuration::get('PS_OS_OUTOFSTOCK_UNPAID'),
        );

        return array_values(array_filter($states));
    }

    private function claimReply($replyId, $orderId, $decision)
    {
        $db = Db::getInstance();
        $ok = $db->insert(
            self::REPLY_TABLE,
            array(
                'id_reply' => pSQL($replyId),
                'id_order' => (int) $orderId,
                'decision' => pSQL($decision),
                'date_add' => date('Y-m-d H:i:s'),
            ),
            false,
            true,
            Db::INSERT_IGNORE
        );

        return $ok && (int) $db->Affected_Rows() > 0;
    }

    private function releaseReply($replyId)
    {
        try {
            Db::getInstance()->delete(self::REPLY_TABLE, '`id_reply` = \'' . pSQL($replyId) . '\'');
        } catch (\Throwable $e) {
            $this->logError('release reply: ' . $e->getMessage());
        }
    }

    /**
     * Adds a private (employee-only) message on the order, shown in the order's Messages panel.
     */
    private function addPrivateNote(Order $order, $text)
    {
        try {
            $customer = new Customer((int) $order->id_customer);
            $email = Validate::isLoadedObject($customer) ? (string) $customer->email : '';

            $idThread = $email !== '' ? (int) CustomerThread::getIdCustomerThreadByEmailAndIdOrder($email, (int) $order->id) : 0;
            if (!$idThread) {
                $thread = new CustomerThread();
                $thread->id_contact = 0;
                $thread->id_customer = (int) $order->id_customer;
                $thread->id_shop = (int) $order->id_shop;
                $thread->id_order = (int) $order->id;
                $thread->id_lang = (int) $order->id_lang;
                $thread->email = $email;
                $thread->status = 'open';
                $thread->token = Tools::passwdGen(12);
                if (!$thread->add()) {
                    return;
                }
                $idThread = (int) $thread->id;
            }

            $message = new CustomerMessage();
            $message->id_customer_thread = $idThread;
            $message->id_employee = 0;
            $message->message = $text;
            $message->private = 1;
            $message->add();
        } catch (\Throwable $e) {
            $this->logError('order note: ' . $e->getMessage());
        }
    }

    /* ------------------------------------------------------------------ */
    /* Payload + HTTP                                                      */
    /* ------------------------------------------------------------------ */

    private function isConfigured()
    {
        return (string) Configuration::get(self::CFG_STORE_ID) !== ''
            && (string) Configuration::get(self::CFG_SECRET) !== ''
            && (string) Configuration::get(self::CFG_BASE_URL) !== '';
    }

    private function isCodOrder(Order $order)
    {
        return in_array((string) $order->module, self::$codModules, true);
    }

    private function buildOrderPayload(Order $order, $event, $stateId, $withTracking)
    {
        $awb = '';
        $trackingUrl = '';
        $carrierName = '';
        if ($withTracking) {
            list($awb, $trackingUrl, $carrierName) = $this->getTracking($order);
        }

        $customer = new Customer((int) $order->id_customer);
        $address = new Address((int) $order->id_address_delivery);
        $hasAddress = Validate::isLoadedObject($address);

        $phone = '';
        $firstName = '';
        $lastName = '';
        if ($hasAddress) {
            $phone = trim((string) $address->phone_mobile) !== '' ? (string) $address->phone_mobile : (string) $address->phone;
            $firstName = (string) $address->firstname;
            $lastName = (string) $address->lastname;
        }
        if ($firstName === '' && Validate::isLoadedObject($customer)) {
            $firstName = (string) $customer->firstname;
            $lastName = (string) $customer->lastname;
        }

        $currency = new Currency((int) $order->id_currency);

        return array(
            'event' => $event,
            'awb' => $awb,
            'tracking_url' => $trackingUrl,
            'carrier' => $carrierName,
            'order' => array(
                'id' => (int) $order->id,
                'number' => (string) $order->reference,
                'status' => $this->statusName($stateId, (int) $order->id_lang),
                'total' => (float) $order->total_paid_tax_incl,
                'currency' => Validate::isLoadedObject($currency) ? (string) $currency->iso_code : 'RON',
                'payment_method' => $this->isCodOrder($order) ? 'cod' : (string) $order->module,
                'billing' => array(
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'phone' => trim($phone),
                    'email' => Validate::isLoadedObject($customer) ? (string) $customer->email : '',
                ),
            ),
        );
    }

    /**
     * @return array{0:string, 1:string, 2:string} awb, tracking url, carrier name
     */
    private function getTracking(Order $order)
    {
        $awb = '';
        $idOrderCarrier = (int) $order->getIdOrderCarrier();
        if ($idOrderCarrier > 0) {
            $orderCarrier = new OrderCarrier($idOrderCarrier);
            if (Validate::isLoadedObject($orderCarrier)) {
                $awb = trim((string) $orderCarrier->tracking_number);
            }
        }
        if ($awb === '') {
            $awb = trim((string) $order->shipping_number);
        }

        $url = '';
        $name = '';
        $carrier = new Carrier((int) $order->id_carrier, (int) $order->id_lang);
        if (Validate::isLoadedObject($carrier)) {
            $name = (string) $carrier->name;
            if ($name === '0') {
                // PrestaShop uses "0" for the shop's own carrier.
                $name = (string) Configuration::get('PS_SHOP_NAME');
            }
            if ($awb !== '' && trim((string) $carrier->url) !== '') {
                $url = str_replace('@', rawurlencode($awb), (string) $carrier->url);
            }
        }

        return array($awb, $url, $name);
    }

    private function statusName($stateId, $idLang)
    {
        if ($stateId <= 0) {
            return '';
        }
        $state = new OrderState((int) $stateId, (int) $idLang);
        if (!Validate::isLoadedObject($state)) {
            return '';
        }

        return is_array($state->name) ? (string) reset($state->name) : (string) $state->name;
    }

    /**
     * Signed POST to mesajeComenzi. Never throws; returns decoded JSON or null on failure.
     *
     * @return array|null
     */
    private function callService(array $payload)
    {
        try {
            $storeId = trim((string) Configuration::get(self::CFG_STORE_ID));
            $secret = (string) Configuration::get(self::CFG_SECRET);
            $baseUrl = rtrim(trim((string) Configuration::get(self::CFG_BASE_URL)), '/');
            if ($storeId === '' || $secret === '' || $baseUrl === '') {
                return null;
            }
            if (!function_exists('curl_init')) {
                $this->logError('cURL indisponibil.');

                return null;
            }

            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($body === false) {
                return null;
            }
            $url = $baseUrl . '/api/webhooks/store/' . rawurlencode($storeId);

            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => array(
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'X-MesajeComenzi-Signature: ' . hash_hmac('sha256', $body, $secret),
                ),
            ));
            $response = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }

            if ($response === false || $code !== 200) {
                $this->logError('HTTP ' . $code . ' pentru ' . (isset($payload['event']) ? $payload['event'] : '?')
                    . ($error !== '' ? ' (' . $error . ')' : ''));

                return null;
            }

            $data = json_decode((string) $response, true);

            return is_array($data) ? $data : array();
        } catch (\Throwable $e) {
            $this->logError('request: ' . $e->getMessage());

            return null;
        }
    }

    private function logError($message)
    {
        try {
            PrestaShopLogger::addLog('mesajeComenzi: ' . $message, 2, null, 'Mesajecomenzi');
        } catch (\Throwable $e) {
            // Logging must never break the shop.
        }
    }

    private function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
