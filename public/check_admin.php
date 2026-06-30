<?php
require_once __DIR__ . '/../config/app.php';

$cfg = require __DIR__ . '/../config/app.php';
$db  = $cfg['db'];

echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>检查原数据库管理员</title></head><body style="font-family:sans-serif;padding:20px">';

try {
    $dsn = "mysql:host={$db['host']};port={$db['port']};charset={$db['charset']}";
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    $pdo->exec("USE `{$db['database']}`");
    echo '<h2>原数据库管理员信息</h2>';
    
    // 查询所有管理员
    $stmt = $pdo->query("SELECT id, username, password, name, status FROM general_admin");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($admins) {
        echo '<table border="1" cellpadding="8" style="border-collapse:collapse">';
        echo '<tr><th>ID</th><th>用户名</th><th>姓名</th><th>密码哈希</th><th>状态</th></tr>';
        foreach ($admins as $admin) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($admin['id']) . '</td>';
            echo '<td>' . htmlspecialchars($admin['username']) . '</td>';
            echo '<td>' . htmlspecialchars($admin['name'] ?? '') . '</td>';
            echo '<td>' . htmlspecialchars($admin['password']) . '</td>';
            echo '<td>' . ($admin['status'] == 1 ? '启用' : '禁用') . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        
        echo '<h3>常用密码的 MD5 哈希值</h3>';
        echo '<ul>';
        $testPasswords = ['12345678', 'admin', '123456', 'admin123', 'password'];
        foreach ($testPasswords as $pwd) {
            echo '<li>' . htmlspecialchars($pwd) . ' → ' . md5($pwd) . '</li>';
        }
        echo '</ul>';
    } else {
        echo '<p style="color:red">没有找到管理员账号</p>';
    }
    
} catch (Exception $e) {
    echo '<p style="color:red">错误: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

echo '</body></html>';