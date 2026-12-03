<?php
/**
 * Re-assign existing ST-DEMO-* products to the correct demo categories.
 *
 * This is an idempotent repair tool for stores where the original seeder put
 * every demo product under "Satellite receivers". It only touches products
 * whose SKU starts with ST-DEMO- and never deletes products.
 *
 * Usage:
 *   php tools/fix_demo_categories.php            # preview only
 *   php tools/fix_demo_categories.php --apply    # write the changes
 *
 * Run it locally or against an approved staging database. Do not point it at
 * production unless you have a current backup.
 */

if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "Run this repair tool from the command line only.\n");
	exit(1);
}

require dirname(__DIR__) . '/config.php';

if (DB_DRIVER !== 'mysqli' || !class_exists('mysqli')) {
	fwrite(STDERR, "This tool requires the mysqli PHP extension and the mysqli database driver.\n");
	exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$apply = in_array('--apply', $argv, true);
$prefix = DB_PREFIX;
$table = static fn(string $name): string => '`' . DB_PREFIX . $name . '`';

try {
	$db = new mysqli(DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE, (int)DB_PORT);
	$db->set_charset('utf8mb4');
} catch (Throwable $exception) {
	fwrite(STDERR, "Could not connect to the configured store database.\n");
	exit(1);
}

// Map SKU fragment -> logical category bucket.
$bucketForSku = static function (string $sku): string {
	if (str_contains($sku, 'IR-')) {
		return 'ir';
	}
	if (str_contains($sku, 'MAGIC-') || str_contains($sku, 'RF-')) {
		return 'remote';
	}
	if (str_contains($sku, 'WIFI-')) {
		return 'accessory';
	}
	return 'receiver';
};

try {
	$categoryResult = $db->query("SELECT c.`category_id`, cd.`name` FROM {$table('category')} c INNER JOIN {$table('category_description')} cd ON cd.`category_id` = c.`category_id` INNER JOIN {$table('category_to_store')} c2s ON c2s.`category_id` = c.`category_id` WHERE c.`status` = 1 AND c2s.`store_id` = 0 ORDER BY c.`sort_order`, c.`category_id`");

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

	$fallbackId = $categoryIds['receiver'] ?? (int)($allCategories[0]['category_id'] ?? 0);
	if (!$fallbackId) {
		throw new RuntimeException('No active category is linked to the default store.');
	}
	$categoryIds += ['receiver' => $fallbackId, 'remote' => $fallbackId, 'ir' => $fallbackId, 'accessory' => $fallbackId];

	$result = $db->query("SELECT p.`product_id`, pc.`value` AS `sku`, MIN(pd.`name`) AS `name`
		FROM {$table('product')} p
		INNER JOIN {$table('product_code')} pc ON pc.`product_id` = p.`product_id` AND pc.`code` = 'sku'
		INNER JOIN {$table('product_description')} pd ON pd.`product_id` = p.`product_id`
		WHERE pc.`value` LIKE 'ST-DEMO-%'
		GROUP BY p.`product_id`, pc.`value`
		ORDER BY p.`product_id`");

	$moves = [];
	while ($product = $result->fetch_assoc()) {
		$bucket = $bucketForSku((string)$product['sku']);
		$target = $categoryIds[$bucket];
		$current = $db->query("SELECT `category_id` FROM {$table('product_to_category')} WHERE `product_id` = " . (int)$product['product_id'])->fetch_all(MYSQLI_ASSOC);
		$currentIds = array_map(static fn(array $row): int => (int)$row['category_id'], $current);
		if ($currentIds === [$target]) {
			continue;
		}
		$moves[] = [
			'product_id' => (int)$product['product_id'],
			'sku' => $product['sku'],
			'name' => $product['name'],
			'bucket' => $bucket,
			'target' => $target,
			'current' => $currentIds,
		];
	}

	if (!$moves) {
		echo "All ST-DEMO-* products already have the expected category. Nothing to do.\n";
		exit(0);
	}

	echo count($moves) . " product(s) need a category change:\n";
	foreach ($moves as $move) {
		echo '  - #' . $move['product_id'] . ' ' . $move['sku'] . ' (' . $move['bucket'] . '): [' . implode(',', $move['current']) . '] -> ' . $move['target'] . "\n";
	}

	if (!$apply) {
		echo "Preview only. Run with --apply to write the changes.\n";
		exit(0);
	}

	$db->begin_transaction();
	$delete = $db->prepare("DELETE FROM {$table('product_to_category')} WHERE `product_id` = ?");
	$insert = $db->prepare("INSERT INTO {$table('product_to_category')} (`product_id`, `category_id`) VALUES (?, ?)");
	foreach ($moves as $move) {
		$delete->bind_param('i', $move['product_id']);
		$delete->execute();
		$insert->bind_param('ii', $move['product_id'], $move['target']);
		$insert->execute();
	}
	$db->commit();
	echo 'Updated ' . count($moves) . " product categor(ies).\n";
} catch (Throwable $exception) {
	if (isset($db) && $db->errno === 0) {
		$db->rollback();
	}
	fwrite(STDERR, $exception->getMessage() . "\n");
	exit(1);
}
