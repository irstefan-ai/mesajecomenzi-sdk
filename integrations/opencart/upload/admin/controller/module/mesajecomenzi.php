<?php
namespace Opencart\Admin\Controller\Extension\Mesajecomenzi\Module;

/**
 * mesajeComenzi admin settings page, install and uninstall.
 */
class Mesajecomenzi extends \Opencart\System\Engine\Controller {
	const ROUTE = 'extension/mesajecomenzi/module/mesajecomenzi';
	const CODE = 'mesajecomenzi';
	const DEFAULT_BASE_URL = 'https://mesajecomenzi.ro';

	public function index(): void {
		$this->load->language(self::ROUTE);

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', $token)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', $token . '&type=module')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link(self::ROUTE, $token)
		];

		$data['save'] = $this->url->link(self::ROUTE . $this->separator() . 'save', $token);
		$data['back'] = $this->url->link('marketplace/extension', $token . '&type=module');

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$data['module_mesajecomenzi_status'] = (int)$this->config->get('module_mesajecomenzi_status');
		$data['module_mesajecomenzi_store_id'] = $this->decoded('store_id');

		$base_url = $this->decoded('base_url');
		$data['module_mesajecomenzi_base_url'] = $base_url !== '' ? $base_url : self::DEFAULT_BASE_URL;

		// The secret is never echoed back; only its last 4 characters are shown as a hint.
		$secret = $this->decoded('secret');

		if ($secret !== '') {
			$data['secret_hint'] = sprintf($this->language->get('text_secret_saved'), substr($secret, -4));
		} else {
			$data['secret_hint'] = $this->language->get('text_secret_missing');
		}

		$data['module_mesajecomenzi_cod_status_id'] = $this->statusSetting('cod_status_id', (int)($this->config->get('payment_cod_order_status_id') ?: $this->config->get('config_order_status_id')));

		$processing = (array)$this->config->get('config_processing_status');
		$data['module_mesajecomenzi_confirmed_status_id'] = $this->statusSetting('confirmed_status_id', $processing ? (int)reset($processing) : 2);
		$data['module_mesajecomenzi_cancelled_status_id'] = $this->statusSetting('cancelled_status_id', 7);

		$shipped = $this->config->get('module_mesajecomenzi_shipped_status');
		$data['module_mesajecomenzi_shipped_status'] = is_array($shipped) ? array_map('intval', $shipped) : [3];

		$data['module_mesajecomenzi_carrier'] = $this->decoded('carrier');
		$data['module_mesajecomenzi_tracking_url'] = $this->decoded('tracking_url');

		$data['complete_statuses'] = [];

		foreach ($data['order_statuses'] as $order_status) {
			if (in_array((int)$order_status['order_status_id'], array_map('intval', (array)$this->config->get('config_complete_status')), true)) {
				$data['complete_statuses'][] = $order_status['name'];
			}
		}

		if ($secret !== '' && defined('HTTP_CATALOG')) {
			$data['cron_url'] = HTTP_CATALOG . 'index.php?route=' . self::ROUTE . $this->separator() . 'cron&token=' . substr(hash_hmac('sha256', 'cron', $secret), 0, 16);
			$data['cron_example'] = sprintf($this->language->get('text_cron_example'), $data['cron_url']);
		} else {
			$data['cron_url'] = '';
			$data['cron_example'] = '';
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view(self::ROUTE, $data));
	}

	public function save(): void {
		$this->load->language(self::ROUTE);

		$json = [];

		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			$json['error'] = $this->language->get('error_permission');
		}

		$post = $this->request->post;

		$store_id = isset($post['module_mesajecomenzi_store_id']) ? trim((string)$post['module_mesajecomenzi_store_id']) : '';
		$secret = isset($post['module_mesajecomenzi_secret']) ? trim((string)$post['module_mesajecomenzi_secret']) : '';
		$base_url = isset($post['module_mesajecomenzi_base_url']) ? rtrim(trim((string)$post['module_mesajecomenzi_base_url']), '/') : '';
		$tracking_url = isset($post['module_mesajecomenzi_tracking_url']) ? trim((string)$post['module_mesajecomenzi_tracking_url']) : '';

		// An empty secret field means "keep the saved secret".
		if ($secret === '') {
			$secret = (string)$this->config->get('module_mesajecomenzi_secret');
		}

		if ($base_url === '') {
			$base_url = self::DEFAULT_BASE_URL;
		}

		if (!$json) {
			if ($store_id === '') {
				$json['error'] = $this->language->get('error_store_id');
			} elseif ($secret === '') {
				$json['error'] = $this->language->get('error_secret');
			} elseif (!preg_match('#^https?://[^\s/]+#i', html_entity_decode($base_url, ENT_QUOTES, 'UTF-8'))) {
				$json['error'] = $this->language->get('error_base_url');
			} elseif ($tracking_url !== '' && !preg_match('#^https?://[^\s/]+#i', html_entity_decode($tracking_url, ENT_QUOTES, 'UTF-8'))) {
				$json['error'] = $this->language->get('error_tracking_url');
			}
		}

		if (!$json) {
			$shipped = [];

			if (isset($post['module_mesajecomenzi_shipped_status']) && is_array($post['module_mesajecomenzi_shipped_status'])) {
				foreach ($post['module_mesajecomenzi_shipped_status'] as $order_status_id) {
					if ((int)$order_status_id > 0) {
						$shipped[] = (int)$order_status_id;
					}
				}
			}

			$settings = [
				'module_mesajecomenzi_status'              => !empty($post['module_mesajecomenzi_status']) ? 1 : 0,
				'module_mesajecomenzi_store_id'            => $store_id,
				'module_mesajecomenzi_secret'              => $secret,
				'module_mesajecomenzi_base_url'            => $base_url,
				'module_mesajecomenzi_cod_status_id'       => isset($post['module_mesajecomenzi_cod_status_id']) ? (int)$post['module_mesajecomenzi_cod_status_id'] : 0,
				'module_mesajecomenzi_confirmed_status_id' => isset($post['module_mesajecomenzi_confirmed_status_id']) ? (int)$post['module_mesajecomenzi_confirmed_status_id'] : 0,
				'module_mesajecomenzi_cancelled_status_id' => isset($post['module_mesajecomenzi_cancelled_status_id']) ? (int)$post['module_mesajecomenzi_cancelled_status_id'] : 0,
				'module_mesajecomenzi_shipped_status'      => array_values(array_unique($shipped)),
				'module_mesajecomenzi_carrier'             => isset($post['module_mesajecomenzi_carrier']) ? trim((string)$post['module_mesajecomenzi_carrier']) : '',
				'module_mesajecomenzi_tracking_url'        => $tracking_url
			];

			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('module_mesajecomenzi', $settings);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	public function install(): void {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "mesajecomenzi_reply` (
			`reply_id` VARCHAR(64) NOT NULL,
			`order_id` INT(11) NOT NULL DEFAULT '0',
			`decision` VARCHAR(16) NOT NULL DEFAULT '',
			`date_added` DATETIME NOT NULL,
			PRIMARY KEY (`reply_id`),
			KEY `order_id` (`order_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

		$separator = $this->separator();

		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode(self::CODE);

		// OpenCart 4.0.x fires "model/checkout/order/addHistory/after", 4.1.x fires
		// "model/checkout/order.addHistory/after". Only one of them ever matches, so both are registered.
		$triggers = [
			'catalog/model/checkout/order/addHistory/after',
			'catalog/model/checkout/order.addHistory/after'
		];

		foreach ($triggers as $trigger) {
			$this->model_setting_event->addEvent([
				'code'        => self::CODE,
				'description' => 'mesajeComenzi: trimite evenimentele comenzii catre WhatsApp',
				'trigger'     => $trigger,
				'action'      => self::ROUTE . $separator . 'eventAddHistory',
				'status'      => 1,
				'sort_order'  => 0
			]);
		}

		// Hourly OpenCart cron as a fallback; the per-minute server cron URL is the main trigger.
		$this->load->model('setting/cron');

		$this->model_setting_cron->deleteCronByCode(self::CODE);
		$this->model_setting_cron->addCron(self::CODE, 'mesajeComenzi: decizii ramburs WhatsApp', 'hour', self::ROUTE . $separator . 'cronTask', true);
	}

	public function uninstall(): void {
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode(self::CODE);

		$this->load->model('setting/cron');
		$this->model_setting_cron->deleteCronByCode(self::CODE);

		$this->db->query("DROP TABLE IF EXISTS `" . DB_PREFIX . "mesajecomenzi_reply`");
	}

	/**
	 * OpenCart 4.0.0.x - 4.0.1.x separates route and method with "|", 4.0.2.0+ with ".".
	 */
	private function separator(): string {
		return version_compare(VERSION, '4.0.2.0', '>=') ? '.' : '|';
	}

	/**
	 * Settings are stored HTML-encoded by the request cleaner; decode them for display/use.
	 */
	private function decoded(string $key): string {
		return html_entity_decode(trim((string)$this->config->get('module_mesajecomenzi_' . $key)), ENT_QUOTES, 'UTF-8');
	}

	private function statusSetting(string $key, int $default): int {
		$value = $this->config->get('module_mesajecomenzi_' . $key);

		return $value === null || $value === '' ? $default : (int)$value;
	}
}
