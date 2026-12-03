<?php
/**
 * Add removable demo receiver products for local design review.
 *
 * Usage:
 *   php tools/seed_demo_receivers.php             # preview only
 *   php tools/seed_demo_receivers.php --apply     # add sample products
 *   php tools/seed_demo_receivers.php --remove    # remove only this seeder's products
 */

if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "Run this seeder from the command line only.\n");
	exit(1);
}

require dirname(__DIR__) . '/config.php';

if (DB_DRIVER !== 'mysqli' || !class_exists('mysqli')) {
	fwrite(STDERR, "This seeder requires the mysqli PHP extension and the mysqli database driver.\n");
	exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
	$db = new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT);
	$db->set_charset('utf8mb4');
} catch (Throwable $exception) {
	fwrite(STDERR, "Could not connect to the configured store database. Check the local database service and config.php.\n");
	exit(1);
}

$prefix = DB_PREFIX;
$marker = 'ST-DEMO-';
$mode = $argv[1] ?? '--preview';

if (!in_array($mode, ['--preview', '--apply', '--remove'], true)) {
	fwrite(STDERR, "Use --preview, --apply, or --remove.\n");
	exit(1);
}

// `category` is a logical bucket, not a category ID: the script resolves each
// bucket to the best matching active category by name, so a fresh install is
// not forced to put every product under "Satellite receivers".
$products = [
	['code' => 'ST-DEMO-4K-001', 'model' => 'ST-DEMO-4K-001', 'category' => 'receiver', 'en' => '4K Satellite Receiver', 'ar' => 'ريسيفر استقبال فضائي 4K', 'description_en' => 'A compact 4K receiver for clear satellite viewing, with a simple setup and responsive remote.', 'description_ar' => 'جهاز استقبال فضائي 4K بتصميم مدمج وإعداد سهل وجهاز تحكم سريع الاستجابة.', 'image' => 'catalog/signaltech/receiver-4k.jpg', 'price' => 2450.00, 'quantity' => 14],
	['code' => 'ST-DEMO-MINI-002', 'model' => 'ST-DEMO-MINI-002', 'category' => 'receiver', 'en' => 'Mini HD Receiver', 'ar' => 'ريسيفر HD ميني', 'description_en' => 'A small HD receiver designed for everyday home viewing and easy installation.', 'description_ar' => 'ريسيفر HD صغير للمشاهدة اليومية في المنزل مع تركيب سهل.', 'image' => 'catalog/signaltech/mini-receiver.jpg', 'price' => 1350.00, 'quantity' => 22],
	['code' => 'ST-DEMO-MAGIC-003', 'model' => 'ST-DEMO-MAGIC-003', 'category' => 'remote', 'en' => 'Smart Voice Remote', 'ar' => 'ريموت ذكي بخاصية البحث الصوتي', 'description_en' => 'A replacement smart remote with voice search and comfortable one-hand controls.', 'description_ar' => 'ريموت ذكي بديل بخاصية البحث الصوتي وأزرار مريحة للاستخدام.', 'image' => 'catalog/signaltech/remote-magic.jpg', 'price' => 420.00, 'quantity' => 35],
	['code' => 'ST-DEMO-IR-004', 'model' => 'ST-DEMO-IR-004', 'category' => 'ir', 'en' => 'IR Extender Kit', 'ar' => 'طقم موسع إشارة الأشعة تحت الحمراء', 'description_en' => 'An IR extender kit for controlling a receiver stored inside a cabinet.', 'description_ar' => 'طقم موسع للأشعة تحت الحمراء للتحكم في الريسيفر عند وضعه داخل وحدة مغلقة.', 'image' => 'catalog/signaltech/ir-extender.jpg', 'price' => 310.00, 'quantity' => 18],
	['code' => 'ST-DEMO-WIFI-005', 'model' => 'ST-DEMO-WIFI-005', 'category' => 'accessory', 'en' => 'USB Wi-Fi Adapter', 'ar' => 'محول واي فاي USB', 'description_en' => 'A compact USB Wi-Fi adapter for compatible receiver models.', 'description_ar' => 'محول واي فاي USB صغير ومتوافق مع موديلات الريسيفر المدعومة.', 'image' => 'catalog/signaltech/wifi-dongle.jpg', 'price' => 280.00, 'quantity' => 27],
	['code' => 'ST-DEMO-RF-006', 'model' => 'ST-DEMO-RF-006', 'category' => 'remote', 'en' => 'RF Remote Control', 'ar' => 'ريموت كنترول RF', 'description_en' => 'An RF remote control that works without pointing directly at the receiver.', 'description_ar' => 'ريموت RF يعمل دون الحاجة إلى توجيهه مباشرة نحو جهاز الاستقبال.', 'image' => 'catalog/signaltech/rf-cloner.jpg', 'price' => 550.00, 'quantity' => 11],
	['code' => 'ST-DEMO-SAT-007', 'model' => 'ST-DEMO-SAT-007', 'category' => 'receiver', 'en' => '4K Receiver with Accessories', 'ar' => 'ريسيفر 4K مع الملحقات', 'description_en' => 'A 4K receiver bundle presented with essential receiver accessories.', 'description_ar' => 'باقة ريسيفر 4K مع ملحقات أساسية للاستقبال والتوصيل.', 'image' => 'catalog/signaltech/slider-accessories.jpg', 'price' => 2890.00, 'quantity' => 8],
];

$quote = static fn(string $name): string => '`' . $name . '`';
$table = static fn(string $name): string => '`' . DB_PREFIX . $name . '`';

try {
	if ($mode === '--remove') {
		$db->begin_transaction();
		$select = $db->prepare("SELECT `product_id` FROM {$table('product_code')} WHERE `code` = 'sku' AND `value` LIKE CONCAT(?, '%')");
		$select->bind_param('s', $marker);
		$select->execute();
		$result = $select->get_result();
		$ids = array_map('intval', array_column($result->fetch_all(MYSQLI_ASSOC), 'product_id'));

		if (!$ids) {
			$db->commit();
			echo "No seeded demo products found.\n";
			exit(0);
		}

		$idList = implode(',', $ids);
		foreach (['product_to_category', 'product_to_store', 'product_to_layout', 'product_description', 'product_code', 'product_image', 'product_discount', 'product_special', 'product_option', 'product_attribute', 'product_filter', 'product_related', 'product_reward', 'product_subscription', 'product_to_download'] as $relatedTable) {
			$db->query("DELETE FROM {$table($relatedTable)} WHERE `product_id` IN ({$idList})");
		}
		$db->query("DELETE FROM {$table('product')} WHERE `product_id` IN ({$idList})");
		$db->commit();
		echo 'Removed ' . count($ids) . " seeded demo products.\n";
		exit(0);
	}

	$languages = [];
	$languageResult = $db->query("SELECT `language_id`, `code` FROM {$table('language')} WHERE `status` = 1");
	while ($language = $languageResult->fetch_assoc()) {
		$code = strtolower($language['code']);
		if (str_starts_with($code, 'en')) {
			$languages['en'] = (int)$language['language_id'];
		} elseif (str_starts_with($code, 'ar')) {
			$languages['ar'] = (int)$language['language_id'];
		}
	}
	if (!$languages) {
		throw new RuntimeException('No enabled English or Arabic language was found. Enable at least one store language before seeding.');
	}

	$categoryResult = $db->query("SELECT c.`category_id`, cd.`name` FROM {$table('category')} c INNER JOIN {$table('category_description')} cd ON cd.`category_id` = c.`category_id` INNER JOIN {$table('category_to_store')} c2s ON c2s.`category_id` = c.`category_id` WHERE c.`status` = 1 AND c2s.`store_id` = 0 ORDER BY c.`sort_order`, c.`category_id`");

	// Resolve each logical bucket to the first category whose name matches it.
	// Matches are ordered most specific first so "IR extender" does not land in
	// the receiver bucket just because both contain "receiver".
	$categoryIds = [];
	$allCategories = [];
	while ($category = $categoryResult->fetch_assoc()) {
		$allCategories[] = $category;
		$name = $category['name'];
		if (preg_match('/ir\b|infra|extender|repeater|أشعة|اشعه|تحت الحمراء|موسع/i', $name)) {
			$categoryIds['ir'] ??= (int)$category['category_id'];
		}
		if (preg_match('/remot|ريموت|تحكم/i', $name)) {
			$categoryIds['remote'] ??= (int)$category['category_id'];
		}
		if (preg_match('/receiver|ريسيفر|رسيفر|استقبال|satellite/i', $name)) {
			$categoryIds['receiver'] ??= (int)$category['category_id'];
		}
		if (preg_match('/accessor|ملحقات|كابل|cable|واي ?فاي|wifi|usb|dongle/i', $name)) {
			$categoryIds['accessory'] ??= (int)$category['category_id'];
		}
	}

	// Fallback: if a bucket has no dedicated category on this install, use the
	// receiver category, then the first active category.
	$fallbackId = $categoryIds['receiver'] ?? (int)($allCategories[0]['category_id'] ?? 0);
	if (!$fallbackId) {
		throw new RuntimeException('No active category is linked to the default store. Add or enable a category, then run the seeder again.');
	}
	$categoryIds += ['receiver' => $fallbackId, 'remote' => $fallbackId, 'ir' => $fallbackId, 'accessory' => $fallbackId];

	$existing = $db->prepare("SELECT `product_id` FROM {$table('product_code')} WHERE `code` = 'sku' AND `value` = ? LIMIT 1");
	$insertProduct = $db->prepare("INSERT INTO {$table('product')} (`master_id`, `model`, `location`, `variant`, `override`, `quantity`, `minimum`, `subtract`, `stock_status_id`, `image`, `date_available`, `manufacturer_id`, `shipping`, `price`, `points`, `weight`, `weight_class_id`, `length`, `width`, `height`, `length_class_id`, `status`, `tax_class_id`, `sort_order`, `date_added`, `date_modified`) VALUES (0, ?, '', '', '', ?, 1, 1, 0, ?, CURDATE(), 0, 1, ?, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, NOW(), NOW())");
	$insertCode = $db->prepare("INSERT INTO {$table('product_code')} (`product_id`, `code`, `value`) VALUES (?, 'sku', ?)");
	$insertDescription = $db->prepare("INSERT INTO {$table('product_description')} (`product_id`, `language_id`, `name`, `description`, `tag`, `meta_title`, `meta_description`, `meta_keyword`) VALUES (?, ?, ?, ?, '', ?, ?, '')");
	$insertCategory = $db->prepare("INSERT INTO {$table('product_to_category')} (`product_id`, `category_id`) VALUES (?, ?)");
	$insertStore = $db->prepare("INSERT INTO {$table('product_to_store')} (`product_id`, `store_id`) VALUES (?, 0)");

	if ($mode === '--preview') {
		echo count($products) . " receiver demo products will be added in " . count($languages) . " enabled language(s):\n";
		foreach ($categoryIds as $bucket => $id) {
			echo '  - ' . $bucket . ' -> category ID ' . $id . "\n";
		}
		echo "Preview only. Run with --apply to add the products.\n";
		exit(0);
	}

	$db->begin_transaction();
	$added = 0;
	$skipped = 0;
	foreach ($products as $product) {
		$sku = $product['code'];
		$existing->bind_param('s', $sku);
		$existing->execute();
		if ($existing->get_result()->fetch_assoc()) {
			$skipped++;
			continue;
		}

		$model = $product['model'];
		$image = $product['image'];
		$quantity = $product['quantity'];
		$price = $product['price'];
		$insertProduct->bind_param('sisd', $model, $quantity, $image, $price);
		$insertProduct->execute();
		$productId = (int)$db->insert_id;

		$insertCode->bind_param('is', $productId, $sku);
		$insertCode->execute();
		foreach ($languages as $languageCode => $languageId) {
			$name = $product[$languageCode];
			$description = $product['description_' . $languageCode];
			$insertDescription->bind_param('iissss', $productId, $languageId, $name, $description, $name, $description);
			$insertDescription->execute();
		}
		$insertCategory->bind_param('ii', $productId, $categoryIds[$product['category']] ?? $fallbackId);
		$insertCategory->execute();
		$insertStore->bind_param('i', $productId);
		$insertStore->execute();
		$added++;
	}
	$db->commit();
	echo "Added {$added} receiver demo products; skipped {$skipped} products already seeded.\n";
	echo "They are marked with SKU prefix ST-DEMO-. Remove them with --remove.\n";
} catch (Throwable $exception) {
	if ($db->errno === 0) {
		$db->rollback();
	}
	fwrite(STDERR, $exception->getMessage() . "\n");
	exit(1);
}
