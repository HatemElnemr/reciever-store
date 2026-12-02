<?php
// APPLICATION
define('APPLICATION', 'Admin');

// Deployment configuration (Railway values override the local defaults).
$app_root = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR;
$app_url = rtrim(getenv('APP_URL') ?: 'http://localhost/opencart/reciever-store/', '/') . '/';
$storage_path = getenv('OC_STORAGE_PATH') ?: ($app_root . 'system/storage/');
$db_hostname = getenv('DB_HOSTNAME') ?: (getenv('MYSQLHOST') ?: 'localhost');
$db_username = getenv('DB_USERNAME') ?: (getenv('MYSQLUSER') ?: 'root');
$db_password = getenv('DB_PASSWORD');
$db_password = ($db_password !== false) ? $db_password : (getenv('MYSQLPASSWORD') ?: '');
$db_database = getenv('DB_DATABASE') ?: (getenv('MYSQLDATABASE') ?: 'reciever');
$db_port = getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306');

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
