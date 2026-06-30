<?php
$cfg = require 'config.php';
$db = $cfg['db'];
$pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset={$db['charset']}", $db['username'], $db['password']);

echo "=== 检查预约时间段表 ===\n\n";
$tables = $pdo->query("SHOW TABLES LIKE 'general_yuyue_date_slot'")->fetchAll();
if (empty($tables)) {
    echo "❌ general_yuyue_date_slot 表不存在!\n";
} else {
    echo "✅ general_yuyue_date_slot 表存在\n\n";
    
    $rows = $pdo->query("SELECT * FROM general_yuyue_date_slot WHERE date >= CURDATE() ORDER BY date, start_time")->fetchAll(PDO::FETCH_ASSOC);
    echo "数据行数: " . count($rows) . "\n";
    foreach ($rows as $r) {
        echo "  id={$r['id']} date={$r['date']} start={$r['start_time']} end={$r['end_time']} number={$r['number']} remaining={$r['remaining']} status={$r['status']}\n";
    }
}

echo "\n=== 检查API响应 ===\n\n";
$date = date('Y-m-d');
echo "查询日期: {$date}\n";

$stmt = $pdo->prepare("SELECT ds.id, ds.start_time, ds.end_time, ds.number, ds.status, COALESCE(booked.count, 0) AS booked_count, ds.number - COALESCE(booked.count, 0) AS remaining FROM general_yuyue_date_slot ds LEFT JOIN (SELECT y_timeid, COUNT(*) AS count FROM general_yuyue_order WHERE y_data = ? AND status != 3 AND cancel != 1 GROUP BY y_timeid) booked ON ds.id = booked.y_timeid WHERE ds.date = ? AND ds.status = 1 ORDER BY ds.start_time ASC");
$stmt->execute([$date, $date]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "SQL查询结果行数: " . count($results) . "\n";
foreach ($results as $r) {
    echo "  id={$r['id']} start={$r['start_time']} end={$r['end_time']} remaining={$r['remaining']}\n";
}

echo "\n=== 完成 ===\n";