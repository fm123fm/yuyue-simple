<?php
/**
 * 登录 / 退出
 */
require_once __DIR__ . '/../includes/functions.php';

if (($_GET['action'] ?? '') === 'logout') {
    unset($_SESSION['admin']);
    flash('success', '已退出登录');
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$username || !$password) {
        $error = '请输入账号和密码';
    } else {
        $row = fetch("SELECT * FROM general_admin WHERE username = ?", [$username]);
        if (!$row) {
            $error = '账号或密码错误';
        } elseif ($row['password'] !== md5($password)) {
            $error = '账号或密码错误';
        } elseif ($row['status'] != 1) {
            $error = '账号已被禁用';
        } else {
            $_SESSION['admin'] = $row;
            execute("UPDATE general_admin SET lastlogin = ? WHERE id = ?", [time(), $row['id']]);
            redirect('index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>登录 - 预约管理系统</title>
<link rel="stylesheet" href="assets/css/admin.css?v=1.0">
</head>
<body class="login-page">
<div class="login-box">
    <h1>📅 预约管理系统</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
    <?php if ($msg = flash('success')): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label class="form-label">账号</label>
            <input type="text" name="username" class="form-control" placeholder="请输入账号" required autofocus>
        </div>
        <div class="form-group">
            <label class="form-label">密码</label>
            <input type="password" name="password" class="form-control" placeholder="请输入密码" required>
        </div>
        <div class="form-group">
            <button type="submit" class="btn">登 录</button>
        </div>
        <div class="footer-tip">默认账号：admin / admin888</div>
    </form>
</div>
</body>
</html>