<?php
/**
 * 数据保存处理
 */
define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');
require_once APP_PATH . 'common.php';

header('Content-Type: application/json');

requireLogin();

$m   = $_POST['m'] ?? '';
$act = $_POST['act'] ?? 'add';
$id  = (int)($_POST['id'] ?? 0);
$data = $_POST['data'] ?? [];

try {
    // 输入数据清理
    if (!empty($data)) {
        array_walk_recursive($data, function(&$v) {
            if (is_string($v)) {
                $v = trim($v);
            }
        });
    }
    
    switch ($m) {
        case 'time':
            $status = isset($data['status']) ? intval($data['status']) : 1;
            if ($act === 'edit' && $id > 0) {
                $oldRow = fetch("SELECT number, remaining FROM general_yuyue_date_slot WHERE id=?", [$id]);
                $diff = $data['number'] - $oldRow['number'];
                $newRemaining = max(0, $oldRow['remaining'] + $diff);
                execute("UPDATE general_yuyue_date_slot SET start_time = ?, end_time = ?, number = ?, remaining = ?, status = ? WHERE id = ?", [
                    $data['start_time'], $data['end_time'], $data['number'], $newRemaining, $status, $id
                ]);
                writeLog('编辑预约时间段');
                header('Location: /admin.php?m=time&date=' . urlencode($oldRow['date'] ?? date('Y-m-d')));
                exit;
            } elseif ($act === 'add') {
                $date = $data['date'] ?? '';
                $startTime = $data['start_time'] ?? '';
                $endTime = $data['end_time'] ?? '';
                $number = intval($data['number'] ?? 10);
                
                if (empty($date)) {
                    echo json_encode(['status' => 0, 'msg' => '请选择日期']);
                    break;
                }
                
                if (empty($startTime) || empty($endTime)) {
                    echo json_encode(['status' => 0, 'msg' => '请选择开始时间和结束时间']);
                    break;
                }
                
                if ($number <= 0) {
                    echo json_encode(['status' => 0, 'msg' => '可预约数必须大于0']);
                    break;
                }
                
                $existing = fetch("SELECT id FROM general_yuyue_date_slot WHERE date = ? AND start_time = ? AND end_time = ?", [$date, $startTime, $endTime]);
                if ($existing) {
                    echo json_encode(['status' => 0, 'msg' => '该日期已存在此时间段']);
                    break;
                }
                
                execute(
                    "INSERT INTO general_yuyue_date_slot (date, time_id, start_time, end_time, number, remaining, status) VALUES (?, 0, ?, ?, ?, ?, ?)",
                    [$date, $startTime, $endTime, $number, $number, $status]
                );
                writeLog('添加预约时间段');
                header('Location: /admin.php?m=time&date=' . urlencode($date));
                exit;
            }
            break;
            
        default:
            echo json_encode(['status' => 0, 'msg' => '无效操作']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 0, 'msg' => '保存失败：' . $e->getMessage()]);
}