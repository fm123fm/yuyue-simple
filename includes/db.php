<?php
/**
 * 数据库连接 (PDO)
 */
require_once __DIR__ . '/../config.php';

function db() {
    static $pdo = null;
    if ($pdo === null) {
        $cfg = require __DIR__ . '/../config.php';
        $db  = $cfg['db'];
        $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset={$db['charset']}";
        try {
            $pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('数据库连接失败: ' . $e->getMessage() . '<br>请先访问 <a href="install.php">install.php</a> 安装数据库。');
        }
    }
    return $pdo;
}

/**
 * 简化的查询辅助
 */
function query($sql, $params = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch($sql, $params = []) {
    return query($sql, $params)->fetch();
}

function fetchAll($sql, $params = []) {
    return query($sql, $params)->fetchAll();
}

function execute($sql, $params = []) {
    return query($sql, $params)->rowCount();
}

function lastInsertId() {
    return db()->lastInsertId();
}

function getLastInsertId() {
    return db()->lastInsertId();
}

function fetchColumn($sql, $params = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}
