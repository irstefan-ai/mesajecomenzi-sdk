<?php
/**
 * Plugin Name: mesajeComenzi WhatsApp Notifications
 * Description: Trimite automat evenimentele comenzii catre mesajeComenzi.ro (confirmare, ramburs 1 tap, AWB CurieRO/Sameday/FAN/Cargus/DPD, callback status).
 * Version: 1.1.0
 * Author: mesajeComenzi.ro
 * Requires Plugins: woocommerce
 */

if (!defined('ABSPATH')) { exit; }

class mesajeComenzi_Notifications {
    const OPTION = 'mesajecomenzi_settings';

    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'register_settings'));
        add_action('rest_api_init', array(__CLASS__, 'register_rest_routes'));
        add_action('woocommerce_thankyou', array(__CLASS__, 'on_order_created'), 20, 1);
        add_action('woocommerce_order_status_changed', array(__CLASS__, 'on_status_changed'), 20, 4);
    }

    public static function menu() {
        add_menu_page('mesajeComenzi', 'mesajeComenzi', 'manage_options', 'mesajecomenzi', array(__CLASS__, 'render_page'), 'dashicons-format-chat', 56);
    }

    public static function register_settings() {
        register_setting('mesajecomenzi', self::OPTION);
    }

    private static function settings() {
        $defaults = array(
            'store_id' => '',
            'secret' => '',
            'base_url' => 'https://mesajecomenzi.ro',
        );
        return wp_parse_args(get_option(self::OPTION, array()), $defaults);
    }

    public static function render_page() {
        $settings = self::settings();
        $callback_url = rest_url('mesajecomenzi/v1/order-reply');
        ?>
        <div class="wrap">
            <h1>mesajeComenzi.ro - Notificari WhatsApp</h1>
            <p>Lipeste Store ID si API Secret din dashboard-ul mesajeComenzi.ro (Integrari &amp; API).</p>
            <form method="post" action="options.php">
                <?php settings_fields('mesajecomenzi'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="mesajecomenzi_store_id">Store ID</label></th>
                        <td><input name="mesajecomenzi_settings[store_id]" id="mesajecomenzi_store_id" type="text" class="regular-text"
                            value="<?php echo esc_attr($settings['store_id']); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="mesajecomenzi_secret">Webhook Secret</label></th>
                        <td><input name="mesajecomenzi_settings[secret]" id="mesajecomenzi_secret" type="password" class="regular-text"
                            value="<?php echo esc_attr($settings['secret']); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="mesajecomenzi_base_url">Base URL</label></th>
                        <td><input name="mesajecomenzi_settings[base_url]" id="mesajecomenzi_base_url" type="url" class="regular-text"
                            value="<?php echo esc_attr($settings['base_url']); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row">Callback URL (Confirmare Ramburs)</th>
                        <td>
                            <code><?php echo esc_html($callback_url); ?></code>
                            <p class="description">Copiaza acest URL in mesajeComenzi.ro (Integrari) pentru actualizarea automata a statusului comenzii cand clientul confirma sau anuleaza rambursul pe WhatsApp.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Salveaza'); ?>
            </form>
        </div>
        <?php
    }

    public static function register_rest_routes() {
        register_rest_route('mesajecomenzi/v1', '/order-reply', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'handle_order_reply'),
            'permission_callback' => '__return_true',
        ));
    }

    public static function handle_order_reply($request) {
        $settings = self::settings();
        $expected = isset($settings['secret']) ? (string) $settings['secret'] : '';
        $provided = (string) $request->get_header('x-mesajecomenzi-secret');
        if ($expected === '' || !hash_equals($expected, $provided)) {
            return new WP_REST_Response(array('error' => 'Unauthorized'), 401);
        }

        $data = $request->get_json_params();
        $raw_id = isset($data['order_id']) ? ltrim((string) $data['order_id'], '#') : '';
        $order = wc_get_order(absint($raw_id));
        if (!$order) {
            return new WP_REST_Response(array('error' => 'Order not found'), 404);
        }

        $note = isset($data['note']) ? sanitize_text_field($data['note']) : 'Raspuns client pe WhatsApp.';
        $status = isset($data['status']) ? sanitize_key($data['status']) : '';
        $order->add_order_note($note);
        if (in_array($status, array('processing', 'cancelled'), true)) {
            $order->update_status($status, $note);
        }
        $order->save();

        return new WP_REST_Response(array('ok' => true, 'order_id' => $order->get_id(), 'status' => $order->get_status()), 200);
    }

    private static function extract_awb($order) {
        $meta_keys = array(
            'awb_sameday',
            'awb_fancourier',
            'awb_cargus',
            'awb_dpd',
            'awb_gls',
            'awb_curiero',
            'sameday_awb',
            '_sameday_awb',
            '_fancourier_awb',
            '_cargus_awb',
            '_dpd_awb',
            '_gls_awb',
            '_tracking_number',
            '_awb',
            'awb',
            '_wc_shipment_tracking_items',
        );
        foreach ($meta_keys as $meta_key) {
            $value = $order->get_meta($meta_key);
            if (!empty($value)) {
                if (is_array($value)) {
                    if (isset($value[0]['tracking_number'])) {
                        return (string) $value[0]['tracking_number'];
                    }
                    if (isset($value['awb'])) {
                        return (string) $value['awb'];
                    }
                    continue;
                }
                return trim((string) $value);
            }
        }
        return '';
    }

    private static function payload_for($order, $event) {
        return array(
            'event' => $event,
            'awb' => self::extract_awb($order),
            'order' => array(
                'id' => $order->get_id(),
                'number' => $order->get_order_number(),
                'status' => $order->get_status(),
                'total' => (float) $order->get_total(),
                'currency' => $order->get_currency(),
                'payment_method' => $order->get_payment_method(),
                'billing' => array(
                    'first_name' => $order->get_billing_first_name(),
                    'last_name' => $order->get_billing_last_name(),
                    'phone' => $order->get_billing_phone(),
                    'email' => $order->get_billing_email(),
                ),
                'items' => array_map(function ($item) {
                    return array('name' => $item->get_name(), 'qty' => $item->get_quantity(), 'total' => (float) $item->get_total());
                }, $order->get_items()),
            ),
        );
    }

    private static function send($order, $event) {
        $settings = self::settings();
        if (empty($settings['store_id']) || empty($settings['secret']) || empty($settings['base_url'])) {
            return;
        }
        $body = wp_json_encode(self::payload_for($order, $event));
        $url = trailingslashit($settings['base_url']) . 'api/webhooks/store/' . rawurlencode($settings['store_id']);
        wp_remote_post($url, array(
            'timeout' => 8,
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-MesajeComenzi-Signature' => hash_hmac('sha256', $body, $settings['secret']),
            ),
            'body' => $body,
        ));
    }

    public static function on_order_created($order_id) {
        $order = wc_get_order($order_id);
        if ($order) { self::send($order, 'order.created'); }
    }

    public static function on_status_changed($order_id, $from, $to, $order) {
        if (!$order) { $order = wc_get_order($order_id); }
        if (!$order) { return; }
        if ($to === 'completed') { self::send($order, 'order.completed'); return; }
        if (in_array($to, array('processing', 'shipped', 'on-hold'), true)) { self::send($order, 'order.status_changed'); }
    }
}

mesajeComenzi_Notifications::init();
