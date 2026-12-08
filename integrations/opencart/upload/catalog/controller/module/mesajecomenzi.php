<?php
namespace Opencart\Catalog\Controller\Extension\Mesajecomenzi\Module;

/**
 * mesajeComenzi storefront side: order events (event handler) and COD decision polling (cron).
 */
class Mesajecomenzi extends \Opencart\System\Engine\Controller {
	const DEFAULT_BASE_URL = 'https://mesajecomenzi.ro';
	const DECISION_COMMENT = 'Decizie client prin WhatsApp (mesajeComenzi).';
	const CANCEL_NOTE = 'Clientul a cerut anularea pe WhatsApp (mesajeComenzi). Verificati expedierea sau plata.';

	/**
	 * Order history rows already handled in this request (guards against double dispatch).
	 *
	 * @var array<string, bool>
	 */
	private static $seen = [];

	/**
	 * Nothing to render if the module is ever placed in a layout.
	 */
	public function index(): string {
		return '';
	}

	/**
	 * Event: catalog/model/checkout/order/addHistory/after (4.0.x) or
	 * catalog/model/checkout/order.addHistory/after (4.1.x).
	 * Args are passed by value on purpose; the handler never changes them.
	 */
	public function eventAddHistory($route = '', $args = [], $output = null): void {
		try {
			if (!$this->isEnabled() || !is_array($args)) {
				return;
			}

			$order_id = isset($args[0]) ? (int)$args[0] : 0;
			$order_status_id = isset($args[1]) ? (int)$args[1] : 0;
			$comment = isset($args[2]) ? (string)$args[2] : '';

			if ($order_id <= 0 || $order_status_id <= 0) {
				return;
			}

			$this->load->model('checkout/order');

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if (!$order_info || (int)$order_info['order_status_id'] !== $order_status_id) {
				return;
			}

			$history = $this->db->query("SELECT `order_history_id`, `order_status_id` FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . (int)$order_id . "' ORDER BY `order_history_id` DESC LIMIT 100")->rows;

			if (!$history) {
				return;
			}

			$key = $order_id . ':' . $history[0]['order_history_id'];

			if (isset(self::$seen[$key])) {
				return;
			}

			self::$seen[$key] = true;

			// Previous real status = newest earlier history row that is neither 0 (void in 4.0.x)
			// nor the 4.1.x void status. None means the order is being placed right now.
			$void_status_id = (int)$this->config->get('config_void_status_id');
			$previous_status_id = 0;

			for ($i = 1, $total = count($history); $i < $total; $i++) {
				$status_id = (int)$history[$i]['order_status_id'];

				if ($status_id > 0 && $status_id !== $void_status_id) {
					$previous_status_id = $status_id;

					break;
				}
			}

			if ($previous_status_id === 0) {
				$this->callService($this->payload($order_info, 'order.created'));

				return;
			}

			$changed = $previous_status_id !== $order_status_id;

			$complete = array_map('intval', (array)$this->config->get('config_complete_status'));

			if (in_array($order_status_id, $complete, true)) {
				if ($changed) {
					$this->callService($this->payload($order_info, 'order.completed'));
				}

				return;
			}

			if (in_array($order_status_id, $this->shippedStatuses(), true)) {
				$comment_awb = $this->extractAwb($comment);

				// Send when the status becomes "shipped", or when an AWB is added later in a comment.
				if ($changed || $comment_awb !== '') {
					$awb = $comment_awb !== '' ? $comment_awb : $this->findAwb($order_id);

					$this->callService($this->payload($order_info, 'order.status_changed', $awb));
				}
			}
		} catch (\Throwable $e) {
			$this->logError('event: ' . $e->getMessage());
		}
	}

	/**
	 * Token-protected URL for the server cron (every minute):
	 * index.php?route=extension/mesajecomenzi/module/mesajecomenzi.cron&token=...
	 * (OpenCart 4.0.0.x - 4.0.1.x: ...mesajecomenzi|cron).
	 */
	public function cron(): void {
		$token = isset($this->request->get['token']) ? (string)$this->request->get['token'] : '';

		$this->response->addHeader('Content-Type: application/json');

		if (!$this->isEnabled() || $token === '' || !hash_equals($this->cronToken(), $token)) {
			$this->response->addHeader('HTTP/1.1 403 Forbidden');
			$this->response->setOutput(json_encode(['ok' => false]));

			return;
		}

		$handled = 0;

		try {
			$handled = $this->pollCod();
		} catch (\Throwable $e) {
			$this->logError('cron: ' . $e->getMessage());
		}

		$this->response->setOutput(json_encode(['ok' => true, 'handled' => $handled]));
	}

	/**
	 * Called by the OpenCart cron (cron/cron, hourly) with cron row values as arguments.
	 */
	public function cronTask(...$unused): void {
		// Refuse direct web calls: this method has no token check of its own.
		$route = isset($this->request->get['route']) ? (string)$this->request->get['route'] : '';

		if (strpos($route, 'mesajecomenzi') !== false || !$this->isEnabled()) {
			return;
		}

		try {
			$this->pollCod();
		} catch (\Throwable $e) {
			$this->logError('cron task: ' . $e->getMessage());
		}
	}

	/**
	 * Fetches COD decisions, applies them and acknowledges them. Returns the number acknowledged.
	 */
	private function pollCod(): int {
		$response = $this->callService(['event' => 'cod.results']);

		if (!is_array($response) || empty($response['replies']) || !is_array($response['replies'])) {
			return 0;
		}

		$this->load->model('checkout/order');

		$initial_status_id = (int)$this->config->get('module_mesajecomenzi_cod_status_id');
		$confirmed_status_id = (int)$this->config->get('module_mesajecomenzi_confirmed_status_id');
		$cancelled_status_id = (int)$this->config->get('module_mesajecomenzi_cancelled_status_id');

		$ack = [];

		foreach ($response['replies'] as $reply) {
			if (!is_array($reply) || !isset($reply['id'])) {
				continue;
			}

			$reply_id = (string)$reply['id'];

			if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $reply_id)) {
				continue;
			}

			$order_ref = isset($reply['order_id']) ? (string)$reply['order_id'] : '';
			$decision = isset($reply['decision']) ? (string)$reply['decision'] : '';

			if (!ctype_digit($order_ref) || !in_array($decision, ['confirmed', 'cancelled'], true)) {
				$ack[] = $reply_id;

				continue;
			}

			$order_id = (int)$order_ref;

			$order_info = $this->model_checkout_order->getOrder($order_id);

			if (!$order_info || $this->paymentMethod($order_info) !== 'cod') {
				$ack[] = $reply_id;

				continue;
			}

			// Claim the reply atomically; a second poll (or a duplicate reply) only acknowledges it.
			if (!$this->claimReply($reply_id, $order_id, $decision)) {
				$ack[] = $reply_id;

				continue;
			}

			$current_status_id = (int)$order_info['order_status_id'];
			$target_status_id = $decision === 'confirmed' ? $confirmed_status_id : $cancelled_status_id;

			try {
				if ($current_status_id > 0 && $current_status_id === $initial_status_id && $target_status_id > 0 && $target_status_id !== $current_status_id) {
					$this->model_checkout_order->addHistory($order_id, $target_status_id, self::DECISION_COMMENT, false);
				} elseif ($decision === 'cancelled' && $current_status_id > 0 && $current_status_id !== $cancelled_status_id) {
					// Order already moved on (e.g. shipped): keep the status, leave a note for the merchant.
					$this->model_checkout_order->addHistory($order_id, $current_status_id, self::CANCEL_NOTE, false);
				}
			} catch (\Throwable $e) {
				$this->releaseReply($reply_id);
				$this->logError('COD order ' . $order_id . ': ' . $e->getMessage());

				continue;
			}

			$ack[] = $reply_id;
		}

		if ($ack) {
			$this->callService(['event' => 'cod.acknowledged', 'ids' => array_values(array_unique($ack))]);
		}

		return count($ack);
	}

	private function claimReply(string $reply_id, int $order_id, string $decision): bool {
		$this->db->query("INSERT IGNORE INTO `" . DB_PREFIX . "mesajecomenzi_reply` SET `reply_id` = '" . $this->db->escape($reply_id) . "', `order_id` = '" . (int)$order_id . "', `decision` = '" . $this->db->escape($decision) . "', `date_added` = NOW()");

		return $this->db->countAffected() > 0;
	}

	private function releaseReply(string $reply_id): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "mesajecomenzi_reply` WHERE `reply_id` = '" . $this->db->escape($reply_id) . "'");
	}

	/**
	 * Builds the order payload expected by mesajeComenzi.
	 */
	private function payload(array $order_info, string $event, string $awb = ''): array {
		$tracking_url = '';
		$carrier = '';

		if ($event === 'order.status_changed') {
			$carrier = $this->setting('carrier');

			$template = $this->setting('tracking_url');

			if ($awb !== '' && $template !== '') {
				$tracking_url = str_replace('{awb}', rawurlencode($awb), $template);
			}
		}

		$first_name = trim((string)(isset($order_info['payment_firstname']) ? $order_info['payment_firstname'] : ''));
		$last_name = trim((string)(isset($order_info['payment_lastname']) ? $order_info['payment_lastname'] : ''));

		// The payment address is optional in OpenCart 4; fall back to the customer name.
		if ($first_name === '' && $last_name === '') {
			$first_name = trim((string)(isset($order_info['firstname']) ? $order_info['firstname'] : ''));
			$last_name = trim((string)(isset($order_info['lastname']) ? $order_info['lastname'] : ''));
		}

		// Order totals are stored in the default currency; convert to the currency the customer paid in.
		$currency_value = isset($order_info['currency_value']) ? (float)$order_info['currency_value'] : 1.0;

		if ($currency_value <= 0) {
			$currency_value = 1.0;
		}

		return [
			'event'        => $event,
			'awb'          => $awb,
			'tracking_url' => $tracking_url,
			'carrier'      => $carrier,
			'order'        => [
				'id'             => (int)$order_info['order_id'],
				'number'         => (string)$order_info['order_id'],
				'status'         => isset($order_info['order_status']) ? (string)$order_info['order_status'] : '',
				'total'          => round((float)$order_info['total'] * $currency_value, 2),
				'currency'       => isset($order_info['currency_code']) ? (string)$order_info['currency_code'] : '',
				'payment_method' => $this->paymentMethod($order_info),
				'billing'        => [
					'first_name' => $first_name,
					'last_name'  => $last_name,
					'phone'      => isset($order_info['telephone']) ? trim((string)$order_info['telephone']) : '',
					'email'      => isset($order_info['email']) ? (string)$order_info['email'] : ''
				]
			]
		];
	}

	/**
	 * "cod" for the core Cash On Delivery extension, else the payment extension code.
	 * 4.0.2+ stores payment_method as ['name' => ..., 'code' => 'cod.cod'];
	 * 4.0.0/4.0.1 had a separate payment_code column ('cod').
	 */
	private function paymentMethod(array $order_info): string {
		$code = '';

		if (isset($order_info['payment_method']) && is_array($order_info['payment_method'])) {
			$code = isset($order_info['payment_method']['code']) ? (string)$order_info['payment_method']['code'] : '';
		} elseif (!empty($order_info['payment_code'])) {
			$code = (string)$order_info['payment_code'];
		} elseif (isset($order_info['payment_method']) && is_string($order_info['payment_method'])) {
			$decoded = json_decode($order_info['payment_method'], true);

			if (is_array($decoded) && isset($decoded['code'])) {
				$code = (string)$decoded['code'];
			} else {
				$code = $order_info['payment_method'];
			}
		}

		$code = trim($code);
		$parts = explode('.', $code);

		if (strtolower($parts[0]) === 'cod') {
			return 'cod';
		}

		return $code;
	}

	/**
	 * Finds an AWB in the newest order history comments (OpenCart has no tracking field).
	 */
	private function findAwb(int $order_id): string {
		$rows = $this->db->query("SELECT `comment` FROM `" . DB_PREFIX . "order_history` WHERE `order_id` = '" . (int)$order_id . "' AND `comment` <> '' ORDER BY `order_history_id` DESC LIMIT 10")->rows;

		foreach ($rows as $row) {
			$awb = $this->extractAwb((string)$row['comment']);

			if ($awb !== '') {
				return $awb;
			}
		}

		return '';
	}

	/**
	 * Accepts "AWB 1234567890", "AWB: FAN-123456", "tracking number 123..." or a comment that is only the number.
	 */
	private function extractAwb(string $text): string {
		$text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8'));

		if ($text === '') {
			return '';
		}

		if (preg_match('/(?:\bAWB\b|\btracking\b|\bcolet\b)\s*(?:nr\.?|numar|number|no\.?)?[\s:#.\-]*((?=[A-Z0-9\-]*\d)[A-Z0-9][A-Z0-9\-]{5,39})/i', $text, $match)) {
			return $match[1];
		}

		if (strlen($text) <= 40 && preg_match('/^((?=[A-Z0-9\-]*\d{6})[A-Z0-9][A-Z0-9\-]{7,39})$/i', $text, $match)) {
			return $match[1];
		}

		return '';
	}

	/**
	 * POSTs a signed JSON payload; returns the decoded response or null. Never throws.
	 */
	private function callService(array $payload) {
		try {
			$store_id = $this->setting('store_id');
			$secret = $this->setting('secret');
			$base_url = rtrim($this->setting('base_url'), '/');

			if ($base_url === '') {
				$base_url = self::DEFAULT_BASE_URL;
			}

			if ($store_id === '' || $secret === '' || !function_exists('curl_init')) {
				return null;
			}

			$body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			if ($body === false) {
				return null;
			}

			$curl = curl_init($base_url . '/api/webhooks/store/' . rawurlencode($store_id));

			curl_setopt($curl, CURLOPT_POST, true);
			curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
			curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
			curl_setopt($curl, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
			curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
			curl_setopt($curl, CURLOPT_TIMEOUT, 8);
			curl_setopt($curl, CURLOPT_HTTPHEADER, [
				'Content-Type: application/json',
				'X-MesajeComenzi-Signature: ' . hash_hmac('sha256', $body, $secret)
			]);

			$response = curl_exec($curl);
			$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
			$error = curl_error($curl);

			curl_close($curl);

			if ($response === false || $status !== 200) {
				$this->logError('HTTP ' . $status . ($error !== '' ? ' ' . $error : '') . ' for ' . (isset($payload['event']) ? $payload['event'] : ''));

				return null;
			}

			$data = json_decode((string)$response, true);

			return is_array($data) ? $data : null;
		} catch (\Throwable $e) {
			$this->logError('request: ' . $e->getMessage());

			return null;
		}
	}

	private function isEnabled(): bool {
		return (bool)$this->config->get('module_mesajecomenzi_status') && $this->setting('store_id') !== '' && $this->setting('secret') !== '';
	}

	private function cronToken(): string {
		return substr(hash_hmac('sha256', 'cron', $this->setting('secret')), 0, 16);
	}

	/**
	 * @return int[]
	 */
	private function shippedStatuses(): array {
		$value = $this->config->get('module_mesajecomenzi_shipped_status');

		if (!is_array($value)) {
			return [3];
		}

		return array_map('intval', $value);
	}

	/**
	 * Settings are stored HTML-encoded by the admin request cleaner.
	 */
	private function setting(string $key): string {
		return html_entity_decode(trim((string)$this->config->get('module_mesajecomenzi_' . $key)), ENT_QUOTES, 'UTF-8');
	}

	private function logError(string $message): void {
		try {
			$this->log->write('mesajeComenzi: ' . $message);
		} catch (\Throwable $e) {
			// Logging must never break checkout.
		}
	}
}
