<?php
/**
 * 入口文件 - 简易路由
 */
require_once __DIR__ . '/includes/functions.php';

$page = $_GET['p'] ?? 'dashboard';
$file = __DIR__ . '/pages/' . basename($page) . '.php';

if (!file_exists($file)) {
    $file = __DIR__ . '/pages/dashboard.php';
}

requireLogin();
require $file;
