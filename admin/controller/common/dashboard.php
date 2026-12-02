<?php
namespace Opencart\Admin\Controller\Common;
/**
 * Class Dashboard
 *
 * Can be loaded using $this->load->controller('common/dashboard');
 *
 * @package Opencart\Admin\Controller\Common
 */
class Dashboard extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('common/dashboard');
		$this->load->language('common/column_left');

		$this->document->addStyle('view/stylesheet/signaltech-dashboard.css');

		$this->document->setTitle($this->language->get('heading_title'));

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		// Dashboard Extensions
		$dashboards = [];

		$this->load->model('setting/extension');

		// Get a list of installed modules
		$extensions = $this->model_setting_extension->getExtensionsByType('dashboard');

		// Add all the modules which have multiple settings for each module
		foreach ($extensions as $extension) {
			// Keep the map and sales analytics panels off the dashboard.
			if (in_array($extension['code'], ['map', 'chart'], true)) {
				continue;
			}

			if ($this->config->get('dashboard_' . $extension['code'] . '_status') && $this->user->hasPermission('access', 'extension/' . $extension['extension'] . '/dashboard/' . $extension['code'])) {
				$output = $this->load->controller('extension/' . $extension['extension'] . '/dashboard/' . $extension['code'] . '.dashboard');

				if (!$output instanceof \Exception) {
					$dashboards[] = [
						'code'       => $extension['code'],
						'width'      => $this->config->get('dashboard_' . $extension['code'] . '_width'),
						'sort_order' => $this->config->get('dashboard_' . $extension['code'] . '_sort_order'),
						'output'     => $output
					];
				}
			}
		}

		$sort_order = [];

		foreach ($dashboards as $key => $value) {
			$sort_order[$key] = $value['sort_order'];
		}

		array_multisort($sort_order, SORT_ASC, $dashboards);

		// Split the array so the columns width is not more than 12 on each row.
		$width = 0;
		$column = [];
		$data['rows'] = [];

		foreach ($dashboards as $dashboard) {
			$column[] = $dashboard;

			$width = ($width + $dashboard['width']);

			if ($width >= 12) {
				$data['rows'][] = $column;

				$width = 0;
				$column = [];
			}
		}

		if ($column) {
			$data['rows'][] = $column;
		}

		if ($this->user->hasPermission('access', 'common/developer')) {
			$data['developer_status'] = true;
		} else {
			$data['developer_status'] = false;
		}

		$data['security'] = $this->load->controller('common/security');

		$data['user_token'] = $this->session->data['user_token'];

		$data['control_groups'] = [];
		$data['control_count'] = 0;
		$data['can_edit_store_name'] = $this->user->hasPermission('modify', 'setting/setting');
		$data['store_name'] = $this->config->get('config_name');
		$data['save_store_name'] = $this->url->link('common/dashboard.saveStoreName', 'user_token=' . $this->session->data['user_token']);

		foreach ($this->getControlGroups() as $group) {
			$links = [];

			foreach ($group['links'] as $link) {
				$permission = $link['permission'] ?? $link['route'];

				if ($this->user->hasPermission('access', $permission)) {
					$links[] = [
						'name' => $this->language->get($link['label']),
						'href' => $this->url->link($link['route'], 'user_token=' . $this->session->data['user_token'])
					];
				}
			}

			if ($links) {
				$data['control_groups'][] = [
					'name'  => $this->language->get($group['label']),
					'icon'  => $group['icon'],
					'links' => $links
				];

				$data['control_count'] += count($links);
			}
		}

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('common/dashboard', $data));
	}

	/**
	 * Save the main store name from the dashboard quick editor.
	 *
	 * @return void
	 */
	public function saveStoreName(): void {
		$this->load->language('common/dashboard');

		$json = [];

		if (!$this->user->hasPermission('modify', 'setting/setting')) {
			$json['error'] = $this->language->get('error_store_name_permission');
		} elseif (!isset($this->request->post['store_name']) || !is_scalar($this->request->post['store_name'])) {
			$json['error'] = $this->language->get('error_store_name');
		} else {
			$store_name = trim((string)$this->request->post['store_name']);

			if (!oc_validate_length($store_name, 1, 64)) {
				$json['error'] = $this->language->get('error_store_name');
			} else {
				$this->load->model('setting/setting');

				$settings = $this->model_setting_setting->getSetting('config');
				$settings['config_name'] = $store_name;
				$this->model_setting_setting->editSetting('config', $settings);

				$json['success'] = $this->language->get('text_store_name_saved');
				$json['store_name'] = $store_name;
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Store sections and their admin routes for the dashboard control center.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getControlGroups(): array {
		return [
			[
				'label' => 'text_catalog',
				'icon'  => 'fa-solid fa-boxes-stacked',
				'links' => [
					['route' => 'catalog/category', 'label' => 'text_category'],
					['route' => 'catalog/product', 'label' => 'text_product'],
					['route' => 'catalog/manufacturer', 'label' => 'text_manufacturer'],
					['route' => 'catalog/option', 'label' => 'text_option'],
					['route' => 'catalog/filter', 'label' => 'text_filter'],
					['route' => 'catalog/filter_group', 'label' => 'text_filter_group'],
					['route' => 'catalog/attribute', 'label' => 'text_attribute'],
					['route' => 'catalog/attribute_group', 'label' => 'text_attribute_group'],
					['route' => 'catalog/review', 'label' => 'text_review'],
					['route' => 'catalog/information', 'label' => 'text_information'],
					['route' => 'catalog/download', 'label' => 'text_download'],
					['route' => 'catalog/identifier', 'label' => 'text_identifier'],
					['route' => 'catalog/subscription_plan', 'label' => 'text_subscription_plan']
				]
			],
			[
				'label' => 'text_cms',
				'icon'  => 'fa-regular fa-newspaper',
				'links' => [
					['route' => 'cms/topic', 'label' => 'text_topic'],
					['route' => 'cms/article', 'label' => 'text_article'],
					['route' => 'cms/comment', 'label' => 'text_comment'],
					['route' => 'cms/antispam', 'label' => 'text_antispam']
				]
			],
			[
				'label' => 'text_sale',
				'icon'  => 'fa-solid fa-receipt',
				'links' => [
					['route' => 'sale/order', 'label' => 'text_order'],
					['route' => 'sale/subscription', 'label' => 'text_subscription'],
					['route' => 'sale/returns', 'label' => 'text_return']
				]
			],
			[
				'label' => 'text_customer',
				'icon'  => 'fa-solid fa-users',
				'links' => [
					['route' => 'customer/customer', 'label' => 'text_customer'],
					['route' => 'customer/customer_group', 'label' => 'text_customer_group'],
					['route' => 'customer/customer_approval', 'label' => 'text_customer_approval'],
					['route' => 'customer/gdpr', 'label' => 'text_gdpr'],
					['route' => 'customer/custom_field', 'label' => 'text_custom_field']
				]
			],
			[
				'label' => 'text_marketing',
				'icon'  => 'fa-solid fa-bullhorn',
				'links' => [
					['route' => 'marketing/marketing', 'label' => 'text_marketing'],
					['route' => 'marketing/coupon', 'label' => 'text_coupon'],
					['route' => 'marketing/affiliate', 'label' => 'text_affiliate'],
					['route' => 'marketing/contact', 'label' => 'text_contact']
				]
			],
			[
				'label' => 'text_design',
				'icon'  => 'fa-solid fa-palette',
				'links' => [
					['route' => 'design/layout', 'label' => 'text_layout'],
					['route' => 'design/theme', 'label' => 'text_theme'],
					['route' => 'design/translation', 'label' => 'text_language_editor'],
					['route' => 'design/banner', 'label' => 'text_banner'],
					['route' => 'design/seo_url', 'label' => 'text_seo_url']
				]
			],
			[
				'label' => 'text_localisation',
				'icon'  => 'fa-solid fa-globe',
				'links' => [
					['route' => 'localisation/language', 'label' => 'text_language'],
					['route' => 'localisation/currency', 'label' => 'text_currency'],
					['route' => 'localisation/location', 'label' => 'text_location'],
					['route' => 'localisation/country', 'label' => 'text_country'],
					['route' => 'localisation/zone', 'label' => 'text_zone'],
					['route' => 'localisation/geo_zone', 'label' => 'text_geo_zone'],
					['route' => 'localisation/tax_class', 'label' => 'text_tax_class'],
					['route' => 'localisation/tax_rate', 'label' => 'text_tax_rate'],
					['route' => 'localisation/order_status', 'label' => 'text_order_status'],
					['route' => 'localisation/subscription_status', 'label' => 'text_subscription_status'],
					['route' => 'localisation/return_status', 'label' => 'text_return_status'],
					['route' => 'localisation/return_action', 'label' => 'text_return_action'],
					['route' => 'localisation/return_reason', 'label' => 'text_return_reason'],
					['route' => 'localisation/stock_status', 'label' => 'text_stock_status'],
					['route' => 'localisation/length_class', 'label' => 'text_length_class'],
					['route' => 'localisation/weight_class', 'label' => 'text_weight_class'],
					['route' => 'localisation/address_format', 'label' => 'text_address_format']
				]
			],
			[
				'label' => 'text_extension',
				'icon'  => 'fa-solid fa-puzzle-piece',
				'links' => [
					['route' => 'marketplace/marketplace', 'label' => 'text_marketplace'],
					['route' => 'marketplace/installer', 'label' => 'text_installer'],
					['route' => 'marketplace/extension', 'label' => 'text_extension'],
					['route' => 'marketplace/modification', 'label' => 'text_modification'],
					['route' => 'marketplace/startup', 'label' => 'text_startup'],
					['route' => 'marketplace/event', 'label' => 'text_event'],
					['route' => 'marketplace/cron', 'label' => 'text_cron']
				]
			],
			[
				'label' => 'text_system',
				'icon'  => 'fa-solid fa-user-shield',
				'links' => [
					['route' => 'setting/store', 'permission' => 'setting/setting', 'label' => 'text_setting'],
					['route' => 'user/user', 'label' => 'text_users'],
					['route' => 'user/user_permission', 'label' => 'text_user_group'],
					['route' => 'user/api', 'label' => 'text_api']
				]
			],
			[
				'label' => 'text_maintenance',
				'icon'  => 'fa-solid fa-screwdriver-wrench',
				'links' => [
					['route' => 'tool/backup', 'label' => 'text_backup'],
					['route' => 'tool/upload', 'label' => 'text_upload'],
					['route' => 'tool/log', 'label' => 'text_log'],
					['route' => 'tool/upgrade', 'label' => 'text_upgrade']
				]
			],
			[
				'label' => 'text_reports',
				'icon'  => 'fa-solid fa-chart-line',
				'links' => [
					['route' => 'report/report', 'label' => 'text_reports'],
					['route' => 'report/online', 'label' => 'text_online'],
					['route' => 'report/statistics', 'label' => 'text_statistics']
				]
			]
		];
	}
}
