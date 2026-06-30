<?php
/**
 * 公共布局 - 头部
 */
require_once __DIR__ . '/functions.php';
$admin = currentAdmin();
$settings = loadSettings();
$siteName = $settings['site_name'] ?? '预约管理系统';
$currentPage = $_GET['p'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle ?? $siteName) ?> - <?= h($siteName) ?></title>
<link rel="stylesheet" href="assets/css/admin.css?v=1.0">
</head>
<body>
<div class="app-layout">
    <!-- 侧边栏 -->
    <aside class="sidebar" id="sidebar">
        <div class="logo">
            <span class="logo-icon">📅</span>
            <span class="logo-text"><?= h($siteName) ?></span>
        </div>
        <nav class="menu">
            <div class="menu-group">
                <a href="?p=dashboard" class="menu-item <?= $currentPage == 'dashboard' ? 'active' : '' ?>">
                    <span class="icon">🏠</span>主页
                </a>
            </div>

            <div class="menu-group">
                <div class="menu-title">订单管理</div>
                <a href="?p=order" class="menu-item <?= $currentPage == 'order' ? 'active' : '' ?>">
                    <span class="icon">📑</span>预约订单
                </a>
                <a href="?p=user" class="menu-item <?= $currentPage == 'user' ? 'active' : '' ?>">
                    <span class="icon">👥</span>用户管理
                </a>
            </div>

            <div class="menu-group">
                <div class="menu-title">系统</div>
                <a href="?p=setting" class="menu-item <?= $currentPage == 'setting' ? 'active' : '' ?>">
                    <span class="icon">⚙️</span>设置
                </a>
            </div>
        </nav>
    </aside>

    <!-- 主内容区 -->
    <div class="main-wrap">
        <header class="header">
            <button class="toggle-btn" onclick="document.getElementById('sidebar').classList.toggle('collapsed')">☰</button>
            <div class="header-right">
                <span class="user-info">👤 <?= h($admin['name'] ?? $admin['username']) ?></span>
                <a href="login.php?action=logout" class="logout">退出</a>
            </div>
        </header>

        <main class="content">
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
    <div class="alert alert-error"><?= h($msg) ?></div>
<?php endif; ?>
