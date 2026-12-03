<?php
namespace Opencart\Catalog\Controller\Common;
/**
 * Class Home
 *
 * Can be called from $this->load->controller('common/home');
 *
 * @package Opencart\Catalog\Controller\Common
 */
class Home extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('common/home');

		$description = $this->config->get('config_description');
		$language_id = $this->config->get('config_language_id');

		if (isset($description[$language_id])) {
			$this->document->setTitle($description[$language_id]['meta_title']);
			$this->document->setDescription($description[$language_id]['meta_description']);
			$this->document->setKeywords($description[$language_id]['meta_keyword']);
		}

		// Models
		$this->load->model('catalog/product');
		$this->load->model('catalog/category');
		$this->load->model('tool/image');

		// Categories for Technical Filter Bar
		$data['categories'] = [];
		$categories = $this->model_catalog_category->getCategories(0);
		foreach ($categories as $category) {
			$product_total = $this->model_catalog_product->getTotalProducts([
				'filter_category_id'  => $category['category_id'],
				'filter_sub_category' => true
			]);

			$data['categories'][] = [
				'category_id' => $category['category_id'],
				'name'        => $category['name'],
				'total'       => $product_total,
				'href'        => $this->url->link('product/category', 'language=' . $this->config->get('config_language') . '&path=' . $category['category_id'])
			];
		}

		$data['total_products'] = $this->model_catalog_product->getTotalProducts();

		// Featured / Store Products
		$data['products'] = [];
		$filter_data = [
			'sort'  => 'p.sort_order',
			'order' => 'ASC',
			'start' => 0,
			'limit' => 6
		];

		$results = $this->model_catalog_product->getProducts($filter_data);

		foreach ($results as $result) {
			if ($result['image'] && is_file(DIR_IMAGE . $result['image'])) {
				$image = $this->model_tool_image->resize($result['image'], $this->config->get('config_image_product_width') ?: 400, $this->config->get('config_image_product_height') ?: 400);
			} else {
				$image = $this->model_tool_image->resize('placeholder.png', $this->config->get('config_image_product_width') ?: 400, $this->config->get('config_image_product_height') ?: 400);
			}

			if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
				$price = $this->currency->format($this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$price = false;
			}

			if (!is_null($result['special']) && (float)$result['special'] >= 0) {
				$special = $this->currency->format($this->tax->calculate($result['special'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
			} else {
				$special = false;
			}

			// Fetch up to 4 technical attributes if defined on the product
			$tech_specs = [];
			$attribute_groups = $this->model_catalog_product->getAttributes($result['product_id']);
			foreach ($attribute_groups as $group) {
				foreach ($group['attribute'] as $attr) {
					if (count($tech_specs) < 4) {
						$tech_specs[] = [
							'name' => $attr['name'],
							'text' => $attr['text']
						];
					}
				}
			}

			// Determine product categories for client-side chip filtering
			$product_cats = $this->model_catalog_product->getCategories($result['product_id']);
			$cat_ids = array_column($product_cats, 'category_id');

			$data['products'][] = [
				'product_id'  => $result['product_id'],
				'model'       => $result['model'] ?? '',
				'sku'         => $result['sku'] ?? '',
				'name'        => $result['name'],
				'description' => oc_substr(trim(strip_tags(html_entity_decode($result['description'], ENT_QUOTES, 'UTF-8'))), 0, 120) . '..',
				'thumb'       => $image,
				'price'       => $price,
				'special'     => $special,
				'quantity'    => (int)($result['quantity'] ?? 0),
				'minimum'     => ($result['minimum'] ?? 1) > 0 ? $result['minimum'] : 1,
				'tech_specs'  => $tech_specs,
				'category_ids'=> implode(',', $cat_ids),
				'href'        => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'])
			];
		}

		$data['cart'] = $this->url->link('common/cart.info', 'language=' . $this->config->get('config_language'));
		$data['cart_add'] = $this->url->link('checkout/cart.add', 'language=' . $this->config->get('config_language'));
		$data['wishlist_add'] = $this->url->link('account/wishlist.add', 'language=' . $this->config->get('config_language'));
		$data['compare_add'] = $this->url->link('product/compare.add', 'language=' . $this->config->get('config_language'));
		$data['compatibility_action'] = $this->url->link('common/home.compatibility', 'language=' . $this->config->get('config_language'));
		$data['search_url'] = $this->url->link('product/search', 'language=' . $this->config->get('config_language'));
		$data['contact'] = $this->url->link('information/contact', 'language=' . $this->config->get('config_language'));
		// Quick-search chips use model families that exist in the demo catalog,
		// so every chip returns a real result. Keep them in Latin script because
		// they are product/model identifiers in both languages.
		$data['brand_chips'] = ['4K', 'HD', 'USB', 'RF'];

		$data['column_left'] = $this->load->controller('common/column_left');
		$data['column_right'] = $this->load->controller('common/column_right');
		$data['content_top'] = $this->load->controller('common/content_top');
		$data['content_bottom'] = $this->load->controller('common/content_bottom');
		$data['footer'] = $this->load->controller('common/footer');
		$data['header'] = $this->load->controller('common/header');

		$this->response->setOutput($this->load->view('common/home', $data));
	}

	/**
	 * Compatibility Search Endpoint (AJAX)
	 *
	 * @return void
	 */
	public function compatibility(): void {
		$this->load->model('catalog/product');
		$this->load->model('tool/image');

		$model_query = isset($this->request->post['model']) ? trim((string)$this->request->post['model']) : '';
		$brand_query = isset($this->request->post['brand']) ? trim((string)$this->request->post['brand']) : '';

		$search_term = $model_query;
		if ($search_term === '' && $brand_query !== '' && $brand_query !== 'all') {
			$search_term = $brand_query;
		}

		$json = [
			'matches' => []
		];

		if ($search_term !== '') {
			$results = $this->model_catalog_product->getProducts([
				'filter_search'      => $search_term,
				'filter_description' => true,
				'start'              => 0,
				'limit'              => 3
			]);

			foreach ($results as $result) {
				if ($this->customer->isLogged() || !$this->config->get('config_customer_price')) {
					$price = $this->currency->format($this->tax->calculate($result['price'], $result['tax_class_id'], $this->config->get('config_tax')), $this->session->data['currency']);
				} else {
					$price = '';
				}

				$json['matches'][] = [
					'product_id' => $result['product_id'],
					'name'       => $result['name'],
					'model'      => $result['model'],
					'price'      => $price,
					'quantity'   => (int)$result['quantity'],
					'href'       => $this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $result['product_id'], true)
				];
			}
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
