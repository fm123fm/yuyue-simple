<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');

try {
    require_once APP_PATH . 'common.php';
    echo "common.php loaded OK\n";
    
    // 测试数据库连接
    $pdo = getDB();
    echo "Database connected OK\n";
    
    // 测试fetch函数
    $users = fetchAll("SELECT 1 as test");
    echo "fetchAll works: " . json_encode($users) . "\n";
    
    echo "All tests passed!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString();
}
