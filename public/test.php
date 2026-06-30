<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');

require_once APP_PATH . 'common.php';

$act = $_GET['act'] ?? '';

echo json_encode([
    'act' => $act,
    'post' => $_POST,
    'get' => $_GET,
    'php_err' => error_get_last()
], JSON_UNESCAPED_UNICODE);
