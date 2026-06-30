<?php
/**
 * 控制台 - 主页统计
 */
$pageTitle = '控制台';
require_once __DIR__ . '/../includes/header.php';

$todayStart = date('Y-m-d');
$todayEnd   = date('Y-m-d');

$todayUser  = fetch("SELECT COUNT(*) AS c FROM general_user_list WHERE DATE(addtime) = ?", [$todayStart])['c'];
$todayOrder = fetch("SELECT COUNT(*) AS c FROM general_yuyue_order WHERE DATE(addtime) = ?", [$todayStart])['c'];
$totalUser  = fetch("SELECT COUNT(*) AS c FROM general_user_list")['c'];
$totalOrder = fetch("SELECT COUNT(*) AS c FROM general_yuyue_order")['c'];
$confirmedOrder  = fetch("SELECT COUNT(*) AS c FROM general_yuyue_order WHERE status IN (1,2)")['c'];
$pendingOrder  = fetch("SELECT COUNT(*) AS c FROM general_yuyue_order WHERE status = 0")['c'];

$trend = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i day"));
    $cnt = fetch("SELECT COUNT(*) AS c FROM general_yuyue_order WHERE DATE(addtime) = ?", [$day]);
    $trend[] = ['date' => $day, 'count' => $cnt['c']];
}

$pendingOrders = fetchAll("SELECT o.*, u.nick as user_name FROM general_yuyue_order o LEFT JOIN general_user_list u ON u.id=o.uid WHERE o.status = 0 ORDER BY o.id DESC LIMIT 5");
?>
<style>
.welcome { background: #fff; padding: 20px; border-radius: 6px; margin-bottom: 20px; }
.welcome h2 { font-size: 20px; margin-bottom: 8px; }
.welcome p { color: #888; }
.stat-card .icon { position: absolute; right: 16px; bottom: 16px; font-size: 36px; opacity: .15; }
.row { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
@media(max-width:900px){ .row { grid-template-columns: 1fr; } }
.chart { height: 280px; padding: 10px 0; }
.bar-group { display: flex; align-items: flex-end; height: 220px; gap: 14px; padding: 0 8px; border-bottom: 1px solid #eee; }
.bar-item { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 4px; }
.bar-fill { width: 100%; background: linear-gradient(to top, #1e88e5, #64b5f6); border-radius: 4px 4px 0 0; min-height: 4px; transition: height .5s; }
.bar-label { font-size: 12px; color: #888; margin-top: 6px; }
.bar-value { font-size: 11px; color: #1e88e5; }
</style>

<div class="welcome">
    <h2>👋 欢迎回来，<?= h($admin['name'] ?? $admin['username']) ?></h2>
    <p>今天是 <?= date('Y-m-d l') ?>，祝您工作愉快！</p>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="badge">今日</span>
        <div class="label">今日注册用户</div>
        <div class="num"><?= $todayUser ?></div>
        <div class="extra">总计 <?= $totalUser ?> 用户</div>
        <span class="icon">👤</span>
    </div>
    <div class="stat-card green">
        <span class="badge">今日</span>
        <div class="label">今日预约订单</div>
        <div class="num"><?= $todayOrder ?></div>
        <div class="extra">总计 <?= $totalOrder ?> 订单</div>
        <span class="icon">📑</span>
    </div>
    <div class="stat-card orange">
        <span class="badge">预约中</span>
        <div class="label">待确认订单</div>
        <div class="num"><?= $pendingOrder ?></div>
        <div class="extra">等待处理</div>
        <span class="icon">⏰</span>
    </div>
    <div class="stat-card red">
        <span class="badge">已确认</span>
        <div class="label">已确认订单</div>
        <div class="num"><?= $confirmedOrder ?></div>
        <div class="extra">含已完成订单</div>
        <span class="icon">✅</span>
    </div>
</div>

<div class="row">
    <div class="card">
        <div class="card-header">
            <div class="card-title">📈 近 7 日订单趋势</div>
        </div>
        <div class="chart">
            <?php $max = max(array_column($trend, 'count')) ?: 1; ?>
            <div class="bar-group">
                <?php foreach ($trend as $t): ?>
                    <div class="bar-item">
                        <div class="bar-value"><?= $t['count'] ?></div>
                        <div class="bar-fill" style="height: <?= ($t['count'] / $max) * 180 ?>px;"></div>
                        <div class="bar-label"><?= date('m-d', strtotime($t['date'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">⏰ 待确认订单</div>
        </div>
        <?php if ($pendingOrders): ?>
            <table class="table">
                <thead><tr><th>订单号</th><th>联系人</th><th>日期</th></tr></thead>
                <tbody>
                <?php foreach ($pendingOrders as $o): ?>
                    <tr>
                        <td><?= h($o['pay_order']) ?></td>
                        <td><?= h($o['name']) ?></td>
                        <td><?= $o['y_data'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#999;text-align:center;padding:30px 0;">暂无待确认订单</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>