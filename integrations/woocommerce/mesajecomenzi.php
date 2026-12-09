<?php
/**
 * Plugin Name:       mesajeComenzi
 * Plugin URI:        https://mesajecomenzi.ro/notificari-whatsapp-woocommerce
 * Description:       Connects WooCommerce to the mesajeComenzi.ro WhatsApp Business Cloud API platform for automated order confirmations, 1-tap Cash-on-Delivery (COD) verification with automatic order status callbacks, and Romanian courier AWB tracking notifications (Sameday, FAN Courier, Cargus, DPD, GLS, CurieRO).
 * Version:           1.2.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            mesajeComenzi.ro
 * Author URI:        https://mesajecomenzi.ro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       mesajecomenzi
 */

namespace MesajeComenzi\WooCommerce;

if (!defined('ABSPATH')) {
    exit;
}

const OPTION_KEY = 'mesajecomenzi_settings';
const ORDER_SENT_META = '_mesajecomenzi_order_created_sent';

function default_settings() {
    return array(
        'store_id' => '',
        'secret'   => '',
        'base_url' => 'https://mesajecomenzi.ro',
    );
}

function load_plugin_settings() {
    $saved = get_option(OPTION_KEY, array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return wp_parse_args($saved, default_settings());
}

function sanitize_settings($input) {
    $defaults = default_settings();
    if (!is_array($input)) {
        return $defaults;
    }

    $store_id = isset($input['store_id']) ? sanitize_text_field(wp_unslash((string) $input['store_id'])) : '';
    $secret   = isset($input['secret']) ? sanitize_text_field(wp_unslash((string) $input['secret'])) : '';
    $raw_url  = isset($input['base_url']) ? trim(wp_unslash((string) $input['base_url'])) : $defaults['base_url'];
    $base_url = $raw_url !== '' ? esc_url_raw($raw_url, array('https')) : $defaults['base_url'];
    if ($base_url === '') {
        $base_url = $defaults['base_url'];
    }

    return array(
        'store_id' => substr($store_id, 0, 120),
        'secret'   => substr($secret, 0, 160),
        'base_url' => untrailingslashit($base_url),
    );
}

function register_plugin_settings() {
    register_setting(
        'mesajecomenzi',
        OPTION_KEY,
        array(
            'type'              => 'array',
            'sanitize_callback' => __NAMESPACE__ . '\\sanitize_settings',
            'default'           => default_settings(),
        )
    );
}

function register_admin_menu() {
    add_menu_page(
        __('mesajeComenzi', 'mesajecomenzi'),
        __('mesajeComenzi', 'mesajecomenzi'),
        'manage_options',
        'mesajecomenzi',
        __NAMESPACE__ . '\\render_settings_page',
        'dashicons-format-chat',
        56
    );
}

function add_plugin_action_links($links) {
    $settings_url  = admin_url('admin.php?page=mesajecomenzi');
    $settings_link = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'mesajecomenzi') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

function render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $settings     = load_plugin_settings();
    $callback_url = rest_url('mesajecomenzi/v1/order-reply');
    ?>
    <div class="wrap">
        <h1><?php echo esc_html__('mesajeComenzi — WooCommerce WhatsApp Notifications', 'mesajecomenzi'); ?></h1>
        <p><?php echo esc_html__('Paste your Store ID and Webhook Secret from your mesajeComenzi.ro dashboard (Integrations & API).', 'mesajecomenzi'); ?></p>
        <form method="post" action="options.php">
            <?php settings_fields('mesajecomenzi'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="mesajecomenzi_store_id"><?php echo esc_html__('Store ID', 'mesajecomenzi'); ?></label>
                    </th>
                    <td>
                        <input
                            name="mesajecomenzi_settings[store_id]"
                            id="mesajecomenzi_store_id"
                            type="text"
                            class="regular-text"
                            autocomplete="off"
                            value="<?php echo esc_attr($settings['store_id']); ?>"
                        />
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="mesajecomenzi_secret"><?php echo esc_html__('Webhook Secret (HMAC-SHA256)', 'mesajecomenzi'); ?></label>
                    </th>
                    <td>
                        <input
                            name="mesajecomenzi_settings[secret]"
                            id="mesajecomenzi_secret"
                            type="password"
                            class="regular-text"
                            autocomplete="new-password"
                            value="<?php echo esc_attr($settings['secret']); ?>"
                        />
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="mesajecomenzi_base_url"><?php echo esc_html__('API Base URL', 'mesajecomenzi'); ?></label>
                    </th>
                    <td>
                        <input
                            name="mesajecomenzi_settings[base_url]"
                            id="mesajecomenzi_base_url"
                            type="url"
                            class="regular-text"
                            value="<?php echo esc_attr($settings['base_url']); ?>"
                        />
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Order Status Callback URL', 'mesajecomenzi'); ?></th>
                    <td>
                        <code><?php echo esc_html($callback_url); ?></code>
                        <p class="description">
                            <?php echo esc_html__('Copy this HTTPS URL into mesajeComenzi.ro (Integrations) so 1-tap WhatsApp COD confirmations or cancellations automatically update the WooCommerce order status.', 'mesajecomenzi'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            <?php submit_button(__('Save Settings', 'mesajecomenzi')); ?>
        </form>
    </div>
    <?php
}

function register_rest_routes() {
    register_rest_route(
        'mesajecomenzi/v1',
        '/order-reply',
        array(
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => __NAMESPACE__ . '\\handle_order_reply',
            'permission_callback' => __NAMESPACE__ . '\\verify_callback_secret',
        )
    );
}

function verify_callback_secret($request) {
    $settings = load_plugin_settings();
    $expected = isset($settings['secret']) ? (string) $settings['secret'] : '';
    $provided = (string) $request->get_header('x-mesajecomenzi-secret');
    if (strlen($expected) < 8 || $provided === '' || !hash_equals($expected, $provided)) {
        return new \WP_Error(
            'mesajecomenzi_unauthorized',
            __('Invalid or missing webhook secret.', 'mesajecomenzi'),
            array('status' => 401)
        );
    }
    return true;
}

function handle_order_reply($request) {
    if (!function_exists('wc_get_order')) {
        return new \WP_REST_Response(array('error' => 'WooCommerce unavailable'), 503);
    }

    $data   = $request->get_json_params();
    $raw_id = is_array($data) && isset($data['order_id']) ? ltrim((string) $data['order_id'], '#') : '';
    $order  = wc_get_order(absint($raw_id));
    if (!$order) {
        return new \WP_REST_Response(array('error' => 'Order not found'), 404);
    }

    $note   = is_array($data) && isset($data['note']) ? sanitize_text_field((string) $data['note']) : __('Customer replied via WhatsApp.', 'mesajecomenzi');
    $status = is_array($data) && isset($data['status']) ? sanitize_key((string) $data['status']) : '';

    if (in_array($status, array('processing', 'cancelled'), true) && $order->get_status() !== $status) {
        $order->update_status($status, $note);
    } else {
        $order->add_order_note($note);
        $order->save();
    }

    return new \WP_REST_Response(
        array(
            'ok'       => true,
            'order_id' => $order->get_id(),
            'status'   => $order->get_status(),
        ),
        200
    );
}

function extract_awb($order) {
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
                    return sanitize_text_field((string) $value[0]['tracking_number']);
                }
                if (isset($value['awb'])) {
                    return sanitize_text_field((string) $value['awb']);
                }
                continue;
            }
            return sanitize_text_field(trim((string) $value));
        }
    }

    return '';
}

function build_order_payload($order, $event) {
    $ship_addr = trim($order->get_shipping_address_1() . ' ' . $order->get_shipping_address_2());
    $ship_city = trim($order->get_shipping_city() . ($order->get_shipping_state() ? ', ' . $order->get_shipping_state() : ''));
    if ($ship_addr === '') {
        $ship_addr = trim($order->get_billing_address_1() . ' ' . $order->get_billing_address_2());
        $ship_city = trim($order->get_billing_city() . ($order->get_billing_state() ? ', ' . $order->get_billing_state() : ''));
    }
    $full_address = trim($ship_addr . ($ship_city !== '' ? ', ' . $ship_city : ''));

    $items = array();
    foreach ($order->get_items() as $item) {
        $items[] = array(
            'name'  => $item->get_name(),
            'qty'   => (int) $item->get_quantity(),
            'total' => (float) $item->get_total(),
        );
    }

    return array(
        'event'            => $event,
        'awb'              => extract_awb($order),
        'payment_url'      => !$order->is_paid() ? $order->get_checkout_payment_url() : '',
        'shipping_address' => $full_address,
        'order'            => array(
            'id'             => $order->get_id(),
            'number'         => $order->get_order_number(),
            'status'         => $order->get_status(),
            'total'          => (float) $order->get_total(),
            'currency'       => $order->get_currency(),
            'payment_method' => $order->get_payment_method(),
            'billing'        => array(
                'first_name' => $order->get_billing_first_name(),
                'last_name'  => $order->get_billing_last_name(),
                'phone'      => $order->get_billing_phone(),
                'email'      => $order->get_billing_email(),
            ),
            'items'          => $items,
        ),
    );
}

function dispatch_order_event($order, $event) {
    $settings = load_plugin_settings();
    if (empty($settings['store_id']) || empty($settings['secret']) || empty($settings['base_url'])) {
        return;
    }

    $body = wp_json_encode(build_order_payload($order, $event));
    if (!is_string($body) || $body === '') {
        return;
    }

    $url = trailingslashit($settings['base_url']) . 'api/webhooks/store/' . rawurlencode($settings['store_id']);
    wp_remote_post(
        $url,
        array(
            'timeout' => 8,
            'headers' => array(
                'Content-Type'              => 'application/json',
                'X-MesajeComenzi-Signature' => hash_hmac('sha256', $body, $settings['secret']),
            ),
            'body'    => $body,
        )
    );
}

function on_order_created($order_id) {
    if (!function_exists('wc_get_order')) {
        return;
    }
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }
    if ($order->get_meta(ORDER_SENT_META) === '1' || $order->get_meta('_mc_order_created_sent') === '1') {
        return;
    }
    $order->update_meta_data(ORDER_SENT_META, '1');
    $order->save_meta_data();
    dispatch_order_event($order, 'order.created');
}

function on_store_api_order_created($order) {
    if ($order && is_object($order) && method_exists($order, 'get_id')) {
        on_order_created($order->get_id());
    }
}

function on_status_changed($order_id, $from, $to, $order) {
    if (!$order && function_exists('wc_get_order')) {
        $order = wc_get_order($order_id);
    }
    if (!$order) {
        return;
    }
    if ($to === 'completed') {
        dispatch_order_event($order, 'order.completed');
        return;
    }
    if (in_array($to, array('ready-for-pickup', 'in-locker', 'locker', 'easybox', 'fanbox', 'pickup'), true)) {
        dispatch_order_event($order, 'order.locker_arrived');
        return;
    }
    if (in_array($to, array('processing', 'shipped', 'on-hold'), true)) {
        dispatch_order_event($order, 'order.status_changed');
    }
}

add_action('admin_menu', __NAMESPACE__ . '\\register_admin_menu');
add_action('admin_init', __NAMESPACE__ . '\\register_plugin_settings');
add_action('rest_api_init', __NAMESPACE__ . '\\register_rest_routes');
add_filter('plugin_action_links_' . plugin_basename(__FILE__), __NAMESPACE__ . '\\add_plugin_action_links');
add_action('woocommerce_checkout_order_processed', __NAMESPACE__ . '\\on_order_created', 20, 1);
add_action('woocommerce_store_api_checkout_order_processed', __NAMESPACE__ . '\\on_store_api_order_created', 20, 1);
add_action('woocommerce_thankyou', __NAMESPACE__ . '\\on_order_created', 20, 1);
add_action('woocommerce_order_status_changed', __NAMESPACE__ . '\\on_status_changed', 20, 4);
