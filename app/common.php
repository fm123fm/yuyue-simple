<?php
/**
 * 公共函数文件
 */
require_once CONF_PATH . 'app.php';

$cfg = require CONF_PATH . 'app.php';
$db  = $cfg['db'];

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 数据库连接
function getDB() {
    global $db;
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host={$db['host']};port={$db['port']};charset={$db['charset']};dbname={$db['database']}";
            $pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die('数据库连接失败：' . $e->getMessage());
        }
    }
    return $pdo;
}

function query($sql, $params = []) {
    $pdo = getDB();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// 带缓存的查询（适合频繁读取、不常变的数据）
$_queryCache = [];
function fetchCached($sql, $params = [], $ttl = 60) {
    global $_queryCache;
    $key = md5($sql . serialize($params));
    if (isset($_queryCache[$key]) && ($_queryCache[$key]['time'] + $ttl) > time()) {
        return $_queryCache[$key]['data'];
    }
    $data = fetch($sql, $params);
    $_queryCache[$key] = ['data' => $data, 'time' => time()];
    return $data;
}

function fetchAllCached($sql, $params = [], $ttl = 60) {
    global $_queryCache;
    $key = md5($sql . serialize($params)) . '_all';
    if (isset($_queryCache[$key]) && ($_queryCache[$key]['time'] + $ttl) > time()) {
        return $_queryCache[$key]['data'];
    }
    $data = fetchAll($sql, $params);
    $_queryCache[$key] = ['data' => $data, 'time' => time()];
    return $data;
}

function clearQueryCache() {
    global $_queryCache;
    $_queryCache = [];
}

function fetch($sql, $params = []) {
    return query($sql, $params)->fetch();
}

function fetchAll($sql, $params = []) {
    return query($sql, $params)->fetchAll();
}

function fetchColumn($sql, $params = []) {
    return query($sql, $params)->fetchColumn();
}

function execute($sql, $params = []) {
    return query($sql, $params)->rowCount();
}

function getLastInsertId() {
    return getDB()->lastInsertId();
}

function h($str) {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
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