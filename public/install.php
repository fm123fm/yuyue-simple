<?php
/**
 * 数据库安装脚本
 */

require_once __DIR__ . '/../config/app.php';

$cfg = require __DIR__ . '/../config/app.php';
$db  = $cfg['db'];

$msg = '';
try {
    $dsn = "mysql:host={$db['host']};port={$db['port']};charset={$db['charset']}";
    $pdo = new PDO($dsn, $db['username'], $db['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db['database']}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$db['database']}`");

    $sqls = [
        // 管理员表（与原项目完全一致）
        "CREATE TABLE IF NOT EXISTS `general_admin` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `username` varchar(12) NOT NULL,
            `name` varchar(255) DEFAULT NULL,
            `password` varchar(35) NOT NULL,
            `gid` int(11) NOT NULL DEFAULT '1',
            `addtime` int(11) NOT NULL,
            `lastlogin` int(11) NOT NULL,
            `status` int(1) NOT NULL DEFAULT '1',
            `text` varchar(255) DEFAULT NULL COMMENT '官方条款',
            `updatetime` datetime DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8",

        // 操作日志
        "CREATE TABLE IF NOT EXISTS `general_admin_action_log` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `user` varchar(50) NOT NULL,
            `text` varchar(255) DEFAULT NULL,
            `addtime` char(11) DEFAULT NULL,
            `ip` varchar(55) DEFAULT NULL COMMENT 'ip地址',
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=utf8 COMMENT='后台人员操作记录'",
        
        // 角色表
        "CREATE TABLE IF NOT EXISTS `general_admin_role` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(50) NOT NULL COMMENT '角色名称',
            `text` varchar(255) DEFAULT NULL COMMENT '说明',
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=utf8 COMMENT='角色表'",
        
        // 预约时间
        "CREATE TABLE IF NOT EXISTS `general_yuyue_time` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `pid` int(2) DEFAULT '0',
            `p_val` varchar(255) DEFAULT NULL,
            `t_val` varchar(255) DEFAULT NULL,
            `number` int(11) DEFAULT '0',
            `list_id` int(11) DEFAULT '0',
            `status` int(3) DEFAULT '1',
            `closed` int(3) DEFAULT '1',
            `paiid` int(11) DEFAULT '0',
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC",

        // 用户表
        "CREATE TABLE IF NOT EXISTS `general_user_list` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `nick` varchar(55) CHARACTER SET utf8mb4 DEFAULT NULL COMMENT '用户昵称',
            `headimg` varchar(155) DEFAULT NULL COMMENT '用户头像',
            `money` decimal(10,2) DEFAULT '0.00' COMMENT '余额',
            `price` decimal(10,2) DEFAULT '0.00' COMMENT '总收入',
            `status` int(3) DEFAULT '1' COMMENT '用户状态  1正常  2封号',
            `openid` varchar(155) DEFAULT NULL,
            `xcx_openid` varchar(255) DEFAULT NULL,
            `unionid` varchar(255) DEFAULT NULL,
            `rel1` int(11) DEFAULT '0',
            `rel2` int(11) DEFAULT '0',
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=utf8 COMMENT='用户表'",
        
        // 用户登录信息
        "CREATE TABLE IF NOT EXISTS `general_user_login` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `uid` int(11) DEFAULT '0',
            `username` varchar(55) DEFAULT NULL,
            `password` varchar(255) DEFAULT NULL,
            `reg_time` datetime DEFAULT NULL,
            `rece_login_time` datetime DEFAULT NULL,
            `mobile` varchar(15) DEFAULT NULL,
            `email` varchar(35) DEFAULT NULL,
            `reg_ip` varchar(55) DEFAULT NULL,
            `reg_city` varchar(255) DEFAULT NULL,
            `reg_province` varchar(255) DEFAULT NULL,
            `session_key` varchar(155) DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=utf8",

        // 预约订单
        "CREATE TABLE IF NOT EXISTS `general_yuyue_order` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `list_id` int(11) DEFAULT NULL COMMENT '预约id',
            `uid` int(11) DEFAULT '0' COMMENT '用户id',
            `money` decimal(10,2) DEFAULT NULL COMMENT '订单金额',
            `paymo` decimal(10,2) DEFAULT '0.00' COMMENT '付款金额',
            `addtime` datetime DEFAULT NULL COMMENT '创建时间',
            `status` int(3) DEFAULT '1' COMMENT '状态 1待付款 2待核销 3已完成 4已取消 5已退款',
            `pay_order` varchar(155) DEFAULT NULL COMMENT '支付订单',
            `cancel` int(2) DEFAULT '0',
            `tz` int(2) DEFAULT '0',
            `ishe` int(2) DEFAULT '0',
            `personid` int(11) DEFAULT '0',
            `y_data` date DEFAULT NULL,
            `y_time` varchar(235) DEFAULT NULL,
            `y_timeid` varchar(255) DEFAULT NULL,
            `specid` int(11) DEFAULT '0',
            `number` int(11) DEFAULT '0',
            `heno` int(11) DEFAULT '0',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC",

        // 系统设置
        "CREATE TABLE IF NOT EXISTS `general_web_text` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(255) NOT NULL,
            `texter` text NOT NULL,
            `addtime` datetime NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8",
    ];

    foreach ($sqls as $sql) {
        $pdo->exec($sql);
    }

    // 创建默认管理员（密码：12345678）
    $adminCfg = $cfg['admin'];
    $exists = $pdo->query("SELECT id FROM general_admin WHERE username = '{$adminCfg['username']}'")->fetch();
    if (!$exists) {
        // MD5('12345678') = 25d55ad283aa400af464c76d713c07ad
        $hash = md5($adminCfg['password']);
        $pdo->prepare("INSERT INTO general_admin (username, password, name, gid, addtime, lastlogin, status) VALUES (?, ?, ?, 1, ?, ?, 1)")
            ->execute([$adminCfg['username'], $hash, '管理员', time(), time()]);
    }

    // 创建默认角色
    $exists = $pdo->query("SELECT id FROM general_admin_role WHERE id = 1")->fetch();
    if (!$exists) {
        $pdo->exec("INSERT INTO general_admin_role (id, name, text) VALUES (1, '超级管理员', '管理员')");
    }

    // 初始化系统设置
    $exists = $pdo->query("SELECT id FROM general_web_text WHERE id = 1")->fetch();
    if (!$exists) {
        $pdo->exec("INSERT INTO general_web_text VALUES (1,'平台协议','平台协议','2022-05-17 00:00:00'),(2,'隐私政策','隐私政策','2022-05-17 00:00:00'),(3,'联系我们','联系我们','2022-05-17 00:00:00')");
    }

    // 演示数据
    $cnt = $pdo->query("SELECT COUNT(*) AS c FROM general_yuyue_time")->fetch();
    if ($cnt['c'] == 0) {
        $pdo->exec("INSERT INTO general_yuyue_time (list_id, p_val, t_val, number, status) VALUES
            (1, '11:00', '12:00', 10, 1), (1, '12:00', '13:00', 10, 1),
            (1, '17:00', '18:00', 10, 1), (1, '18:00', '19:00', 10, 1),
            (2, '14:00', '15:00', 5, 1), (2, '15:00', '16:00', 5, 1),
            (3, '09:00', '10:00', 8, 1), (3, '14:00', '15:00', 8, 1),
            (4, '08:00', '09:00', 4, 1), (4, '09:00', '10:00', 4, 1)");
    }

    $cnt = $pdo->query("SELECT COUNT(*) AS c FROM general_user_list")->fetch();
    if ($cnt['c'] == 0) {
        $pdo->exec("INSERT INTO general_user_list (nick, headimg, openid, status) VALUES
            ('张三', '', 'demo001', 1), ('李四', '', 'demo002', 1), ('王五', '', 'demo003', 1)");
    }

    $msg = '安装成功！默认账号：admin / 12345678';
} catch (Exception $e) {
    $msg = '安装失败：' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>安装 - 预约管理系统</title>
<link rel="stylesheet" href="../public/admin/layuiadmin/layui/css/layui.css">
<link rel="stylesheet" href="../public/admin/layuiadmin/style/admin.css">
<style>
body{background:#f2f2f2;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
.box{background:#fff;padding:40px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.1);text-align:center;max-width:500px}
h1{margin:0 0 20px;font-size:22px;color:#333}
.btn{display:inline-block;margin-top:20px;padding:10px 30px;background:#1e88e5;color:#fff;text-decoration:none;border-radius:4px}
.ok{color:#52c41a;font-size:18px;font-weight:bold}
.err{color:#f5222d;font-size:18px;font-weight:bold}
ul{text-align:left;line-height:1.8;color:#666;padding-left:20px}
</style>
</head>
<body>
<div class="box">
    <h1>预约管理系统 - 安装</h1>
    <?php if (strpos($msg, '成功') !== false): ?>
        <p class="ok">✓ <?= htmlspecialchars($msg) ?></p>
        <ul>
            <li>数据库：<b><?= htmlspecialchars($db['database']) ?></b></li>
            <li>用户名：<b>admin</b></li>
            <li>密  码：<b>12345678</b></li>
        </ul>
        <a class="btn layui-btn" href="login.php">立即登录</a>
    <?php else: ?>
        <p class="err">✗ <?= htmlspecialchars($msg) ?></p>
        <a class="btn layui-btn" href="install.php">重试</a>
    <?php endif; ?>
</div>
</body>
</html>