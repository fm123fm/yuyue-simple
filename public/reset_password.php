<?php
require_once __DIR__ . '/../config/app.php';

$cfg = require __DIR__ . '/../config/app.php';
$db  = $cfg['db'];

echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>重置密码</title></head><body style="font-family:sans-serif;padding:20px">';

try {
    $dsn = "mysql:host={$db['host']};port={$db['port']};charset={$db['charset']}";
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    $pdo->exec("USE `{$db['database']}`");
    
    // 重置所有管理员密码为 12345678
    $newHash = md5('12345678');
    $stmt = $pdo->prepare("UPDATE general_admin SET password = ? WHERE username = 'admin'");
    $stmt->execute([$newHash]);
    
    $affected = $stmt->rowCount();
    
    if ($affected > 0) {
        echo '<h2 style="color:green">✓ 密码重置成功！</h2>';
        echo '<p>用户名: <b>admin</b></p>';
        echo '<p>新密码: <b>12345678</b></p>';
        echo '<p><a href="login.php" style="color:#1e88e5;font-size:18px">点击这里登录</a></p>';
    } else {
        echo '<p style="color:red">未找到 admin 账号</p>';
    }
    
} catch (Exception $e) {
    echo '<p style="color:red">错误: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '</body></html>';