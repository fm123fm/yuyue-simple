<?php
/**
 * 公共函数
 */
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flash($key, $msg = null) {
    if ($msg === null) {
        $v = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $v;
    }
    $_SESSION['flash'][$key] = $msg;
}

function currentAdmin() {
    return $_SESSION['admin'] ?? null;
}

function requireLogin() {
    if (!currentAdmin()) {
        flash('error', '请先登录');
        redirect('login.php');
    }
}

function writeLog($text) {
    $admin = currentAdmin();
    $user  = $admin['username'] ?? 'guest';
    query("INSERT INTO general_admin_action_log (user, text, addtime, ip) VALUES (?, ?, ?, ?)",
        [$user, $text, time(), $_SERVER['REMOTE_ADDR'] ?? '']);
}

function getSetting($key, $default = '') {
    $row = fetch("SELECT v FROM general_web_text WHERE k = ?", [$key]);
    return $row ? $row['v'] : $default;
}

function setSetting($key, $value) {
    $exists = fetch("SELECT id FROM general_web_text WHERE k = ?", [$key]);
    if ($exists) {
        execute("UPDATE general_web_text SET v = ? WHERE k = ?", [$value, $key]);
    } else {
        execute("INSERT INTO general_web_text (k, v) VALUES (?, ?)", [$key, $value]);
    }
}

function loadSettings() {
    $rows = fetchAll("SELECT k, v FROM general_web_text");
    $out  = [];
    foreach ($rows as $r) { $out[$r['k']] = $r['v']; }
    return $out;
}