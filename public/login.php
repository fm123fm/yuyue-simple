<?php
/**
 * 后台登录页面
 */
define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');

require_once APP_PATH . 'common.php';

// 安全响应头
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' https:; img-src 'self' data: https:; font-src 'self' data:;");

$act = $_GET['act'] ?? '';

// 退出登录
if ($act === 'logout') {
    session_destroy();
    flash('success', '已安全退出');
    redirect('login.php');
}

if ($act === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // 登录频率限制：同一IP 5分钟内最多尝试5次
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rateKey = 'login_attempts_' . $ip;
    $attempts = $_SESSION[$rateKey] ?? ['count' => 0, 'first' => time()];
    
    if ($attempts['count'] >= 5 && (time() - $attempts['first']) < 300) {
        $wait = 300 - (time() - $attempts['first']);
        echo json_encode(['status' => 0, 'msg' => "登录尝试过于频繁，请{$wait}秒后再试"]);
        exit;
    }
    
    if ($attempts['count'] >= 5) {
        $attempts = ['count' => 1, 'first' => time()];
    }
    
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($password)) {
        echo json_encode(['status' => 0, 'msg' => '请输入用户名和密码']);
        exit;
    }
    
    $row = fetch("SELECT * FROM general_admin WHERE username = ? AND status = 1", [$username]);
    
    // 使用 MD5 加密（与原项目一致）
    $pwdHash = md5($password);
    
    if ($row && $pwdHash === $row['password']) {
        unset($_SESSION[$rateKey]); // 清除尝试记录
        $_SESSION['admin'] = [
            'id'       => $row['id'],
            'username' => $row['username'],
            'name'     => $row['name'],
            'gid'      => $row['gid'],
        ];
        execute("UPDATE general_admin SET lastlogin = ? WHERE id = ?", [time(), $row['id']]);
        writeLog('登录系统');
        echo json_encode(['status' => 1, 'msg' => '登录成功']);
    } else {
        $attempts['count']++;
        $_SESSION[$rateKey] = $attempts;
        $remaining = 5 - $attempts['count'];
        $msg = $remaining > 0 ? "用户名或密码错误（还剩{$remaining}次机会）" : '登录尝试过于频繁，请5分钟后再试';
        echo json_encode(['status' => 0, 'msg' => $msg]);
    }
    exit;
}

// 显示登录页面
$success = flash('success');
$error = flash('error');
include APP_PATH . 'admin/view/login.html';