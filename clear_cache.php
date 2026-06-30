<?php
/**
 * 缓存清理脚本
 * 用于清除过期的数据和临时文件
 */

echo "=== 开始清理缓存 ===\n\n";

require_once __DIR__ . '/includes/db.php';

// 1. 清理过期的预约时间段（3天前的）
echo "1. 清理过期的预约时间段...\n";
$deletedSlots = execute("DELETE FROM general_yuyue_date_slot WHERE date < DATE_SUB(CURDATE(), INTERVAL 3 DAY)");
echo "   - 已删除 {$deletedSlots} 条过期时间段记录\n\n";

// 2. 清理已取消超过15天的订单
echo "2. 清理已取消的过期订单...\n";
$deletedOrders = execute("DELETE FROM general_yuyue_order WHERE cancel = 1 AND addtime < DATE_SUB(NOW(), INTERVAL 15 DAY)");
echo "   - 已删除 {$deletedOrders} 条过期订单记录\n\n";

// 3. 清理过期的临时session文件（如果有）
echo "3. 清理Session文件...\n";
$sessionPath = session_save_path() ?: sys_get_temp_dir();
$sessionFiles = glob($sessionPath . '/sess_*');
$count = 0;
if ($sessionFiles) {
    $expireTime = time() - 86400; // 24小时前的session
    foreach ($sessionFiles as $file) {
        if (filemtime($file) < $expireTime) {
            @unlink($file);
            $count++;
        }
    }
}
echo "   - 已清理 {$count} 个过期session文件\n\n";

// 4. 清理PHP OPcache（如果启用）
echo "4. 清理PHP OPcache...\n";
if (function_exists('opcache_reset')) {
    if (opcache_reset()) {
        echo "   - OPcache 已重置\n";
    } else {
        echo "   - OPcache 重置失败\n";
    }
} else {
    echo "   - OPcache 未启用\n";
}
echo "\n";

// 5. 清理临时上传文件
echo "5. 清理临时文件...\n";
$tempDir = sys_get_temp_dir();
$tempFiles = glob($tempDir . '/php*');
$count = 0;
if ($tempFiles) {
    $expireTime = time() - 3600; // 1小时前的临时文件
    foreach ($tempFiles as $file) {
        if (is_file($file) && filemtime($file) < $expireTime) {
            @unlink($file);
            $count++;
        }
    }
}
echo "   - 已清理 {$count} 个临时文件\n\n";

// 6. 重新生成未来3天的预约时间段
echo "6. 重新生成预约时间段...\n";
for ($i = 0; $i < 3; $i++) {
    $date = date('Y-m-d', strtotime("+{$i} day"));
    $existingCount = fetchColumn("SELECT COUNT(*) FROM general_yuyue_date_slot WHERE date = ?", [$date]);
    if ($existingCount == 0) {
        $timeSlots = fetchAll("SELECT id, p_val AS start_time, t_val AS end_time, number, status FROM general_yuyue_time WHERE status = 1 ORDER BY p_val ASC");
        foreach ($timeSlots as $slot) {
            execute(
                "INSERT INTO general_yuyue_date_slot (date, time_id, start_time, end_time, number, remaining, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$date, $slot['id'], $slot['start_time'], $slot['end_time'], $slot['number'], $slot['number'], $slot['status']]
            );
        }
        echo "   - 已为 {$date} 生成 " . count($timeSlots) . " 个时间段\n";
    } else {
        echo "   - {$date} 已存在 {$existingCount} 个时间段\n";
    }
}
echo "\n";

echo "=== 缓存清理完成 ===\n";