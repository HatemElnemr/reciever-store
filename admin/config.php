<?php
// APPLICATION
define('APPLICATION', 'Admin');

// Deployment configuration (Railway values override the local defaults).
$app_root = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR;
$app_url = rtrim(getenv('APP_URL') ?: 'http://localhost/opencart/reciever-store/', '/') . '/';
$storage_path = getenv('OC_STORAGE_PATH') ?: ($app_root . 'system/storage/');
$db_host_env = getenv('DB_HOSTNAME') ?: getenv('MYSQLHOST');
$db_user_env = getenv('DB_USERNAME') ?: getenv('MYSQLUSER');
$db_name_env = getenv('DB_DATABASE') ?: getenv('MYSQLDATABASE');
$db_hostname = $db_host_env ?: 'localhost';
$db_username = $db_user_env ?: 'root';
$db_password = getenv('DB_PASSWORD');
$db_password = ($db_password !== false) ? $db_password : (getenv('MYSQLPASSWORD') ?: '');
$db_database = $db_name_env ?: 'reciever';
$db_port = getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306');

if (getenv('RAILWAY_ENVIRONMENT') !== false) {
	$missing_database_settings = [];
	if (!$db_host_env) {
		$missing_database_settings[] = 'DB_HOSTNAME';
	}
	if (!$db_user_env) {
		$missing_database_settings[] = 'DB_USERNAME';
	}
	if (!$db_name_env) {
		$missing_database_settings[] = 'DB_DATABASE';
	}
	if ($missing_database_settings) {
		http_response_code(503);
		exit('Railway database settings are missing: ' . implode(', ', $missing_database_settings) . '. Reference the matching MYSQLHOST, MYSQLUSER, and MYSQLDATABASE variables from your Railway MySQL service.');
	}
}

// HTTP
define('HTTP_SERVER', $app_url . 'admin/');
define('HTTP_CATALOG', $app_url);

// DIR
define('DIR_OPENCART', rtrim($app_root, '/\\') . DIRECTORY_SEPARATOR);
define('DIR_APPLICATION', DIR_OPENCART . 'admin/');
define('DIR_EXTENSION', DIR_OPENCART . 'extension/');
define('DIR_IMAGE', DIR_OPENCART . 'image/');
define('DIR_SYSTEM', DIR_OPENCART . 'system/');
define('DIR_CATALOG', DIR_OPENCART . 'catalog/');
define('DIR_STORAGE', rtrim(str_replace('\\', '/', $storage_path), '/') . '/');
define('DIR_LANGUAGE', DIR_APPLICATION . 'language/');
define('DIR_TEMPLATE', DIR_APPLICATION . 'view/template/');
define('DIR_CONFIG', DIR_SYSTEM . 'config/');
define('DIR_CACHE', DIR_STORAGE . 'cache/');
define('DIR_DOWNLOAD', DIR_STORAGE . 'download/');
define('DIR_LOGS', DIR_STORAGE . 'logs/');
define('DIR_SESSION', DIR_STORAGE . 'session/');
define('DIR_UPLOAD', DIR_STORAGE . 'upload/');

// DB
define('DB_DRIVER', 'mysqli');
define('DB_HOSTNAME', $db_hostname);
define('DB_USERNAME', $db_username);
define('DB_PASSWORD', $db_password);
define('DB_DATABASE', $db_database);
define('DB_PORT', $db_port);
define('DB_PREFIX', getenv('DB_PREFIX') ?: 'oc_');

define('DB_SSL_KEY', '');
define('DB_SSL_CERT', '');
define('DB_SSL_CA', '');

// OpenCart API
define('OPENCART_SERVER', 'https://www.opencart.com/');
