<?php
/**
 * 小程序 API 接口 - 简化版
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');

require_once APP_PATH . 'common.php';

$config = require __DIR__ . '/../config.php';

cleanExpiredData();

$act = $_GET['act'] ?? ($_POST['act'] ?? '');
if (empty($act)) {
    $input = json_decode(file_get_contents('php://input'), true);
    if ($input && isset($input['act'])) {
        $act = $input['act'];
    }
}

switch ($act) {
    case 'user/wxLogin':
        wxLogin();
        break;
    case 'booking/submit':
        submitBooking();
        break;
    case 'booking/orders':
        getOrders();
        break;
    case 'booking/cancel':
        cancelBooking();
        break;
    case 'booking/times':
        getBookingTimes();
        break;
    default:
        echo json_encode(['status' => 0, 'msg' => '接口不存在: ' . $act]);
}

function cleanExpiredData() {
    execute("DELETE FROM general_yuyue_date_slot WHERE date < DATE_SUB(CURDATE(), INTERVAL 3 DAY)");
    generateDateSlots();
}

function generateDateSlots() {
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
        }
    }
}

function wxLogin() {
    global $config;
    
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    if (isset($_GET['code'])) {
        $input['code'] = $_GET['code'];
    }
    
    $code = $input['code'] ?? '';
    $nickName = $input['nickName'] ?? '微信用户';
    $avatarUrl = $input['avatarUrl'] ?? '';
    
    // 过滤微信临时路径（http://tmp/），这些路径仅在开发者工具中有效
    if (strpos($avatarUrl, 'http://tmp/') === 0) {
        $avatarUrl = '';
    }
    
    if (empty($code)) {
        echo json_encode(['status' => 0, 'msg' => 'code 不能为空']);
        exit;
    }
    
    $openid = '';
    
    $wxAppid = $config['wechat']['appid'] ?? '';
    $wxSecret = $config['wechat']['secret'] ?? '';
    
    if (!empty($wxAppid) && !empty($wxSecret)) {
        $url = "https://api.weixin.qq.com/sns/jscode2session?appid={$wxAppid}&secret={$wxSecret}&js_code={$code}&grant_type=authorization_code";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $result = curl_exec($ch);
        curl_close($ch);
        
        $data = json_decode($result, true);
        if (!empty($data['openid'])) {
            $openid = $data['openid'];
        }
    }
    
    if (empty($openid)) {
        echo json_encode(['status' => 0, 'msg' => '无法获取openid，请检查config.php中的微信配置']);
        exit;
    }
    
    $user = fetch("SELECT * FROM general_user_list WHERE openid = ?", [$openid]);
    
    if (!$user) {
        execute(
            "INSERT INTO general_user_list (openid, nick, headimg, status) VALUES (?, ?, ?, 1)",
            [$openid, $nickName, $avatarUrl]
        );
        $userId = getLastInsertId();
        $user = fetch("SELECT * FROM general_user_list WHERE id = ?", [$userId]);
    } else {
        execute(
            "UPDATE general_user_list SET nick = ?, headimg = ? WHERE id = ?",
            [$nickName, $avatarUrl, $user['id']]
        );
        $user['nick'] = $nickName;
        $user['headimg'] = $avatarUrl;
    }
    
    $token = md5($openid . time());
    
    echo json_encode([
        'status' => 1,
        'msg' => '登录成功',
        'data' => [
            'user' => [
                'id' => $user['id'],
                'openid_hash' => md5($openid),
                'nick' => $user['nick'],
                'headimg' => $user['headimg'],
            ],
            'token' => $token,
        ]
    ]);
}

function submitBooking() {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    $userId = intval($input['userId'] ?? 0);
    $name = trim($input['name'] ?? '');
    $phone = trim($input['phone'] ?? '');
    $date = $input['date'] ?? '';
    $timeSlot = trim($input['timeSlot'] ?? '');
    $timeId = intval($input['timeId'] ?? 0);
    $remark = trim($input['remark'] ?? '');
    
    if ($userId <= 0) {
        echo json_encode(['status' => 0, 'msg' => '用户未登录']);
        exit;
    }
    
    if (empty($name) || empty($phone) || empty($date) || empty($timeSlot)) {
        echo json_encode(['status' => 0, 'msg' => '请填写完整信息']);
        exit;
    }
    
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
        echo json_encode(['status' => 0, 'msg' => '手机号格式不正确']);
        exit;
    }
    
    if ($timeId <= 0) {
        echo json_encode(['status' => 0, 'msg' => '请选择预约时间段']);
        exit;
    }
    
    $timeSlotInfo = fetch("SELECT * FROM general_yuyue_date_slot WHERE id = ?", [$timeId]);
    if (!$timeSlotInfo || $timeSlotInfo['status'] != 1) {
        echo json_encode(['status' => 0, 'msg' => '该时间段不存在或已禁用']);
        exit;
    }
    
    if ($timeSlotInfo['date'] != $date) {
        echo json_encode(['status' => 0, 'msg' => '日期与时间段不匹配']);
        exit;
    }
    
    $currentTime = date('H:i');
    $today = date('Y-m-d');
    if ($date == $today && strcmp($timeSlotInfo['start_time'], $currentTime) < 0) {
        echo json_encode(['status' => 0, 'msg' => '该时间段已过，无法预约']);
        exit;
    }
    if ($date < $today) {
        echo json_encode(['status' => 0, 'msg' => '不能预约过去的日期']);
        exit;
    }
    
    $bookedCount = fetchColumn(
        "SELECT COUNT(*) FROM general_yuyue_order WHERE y_timeid = ? AND y_data = ? AND status != 3 AND cancel != 1",
        [$timeId, $date]
    );
    
    if ($bookedCount >= $timeSlotInfo['number']) {
        echo json_encode(['status' => 0, 'msg' => '该时间段预约已满']);
        exit;
    }
    
    $orderNo = 'YY' . date('YmdHis') . rand(1000, 9999);
    
    execute(
        "INSERT INTO general_yuyue_order (uid, name, phone, money, addtime, status, pay_order, y_data, y_time, y_timeid, cancel) 
         VALUES (?, ?, ?, 0, NOW(), 0, ?, ?, ?, ?, 0)",
        [$userId, $name, $phone, $orderNo, $date, $timeSlot, $timeId]
    );
    
    $newRemaining = $timeSlotInfo['number'] - ($bookedCount + 1);
    execute("UPDATE general_yuyue_date_slot SET remaining = ? WHERE id = ?", [$newRemaining, $timeId]);
    
    echo json_encode([
        'status' => 1,
        'msg' => '预约成功',
        'data' => [
            'orderId' => getLastInsertId(),
            'orderNo' => $orderNo,
            'remaining' => $newRemaining
        ]
    ]);
}

function getOrders() {
    execute("DELETE FROM general_yuyue_order WHERE cancel = 1 AND addtime < DATE_SUB(NOW(), INTERVAL 15 DAY)");
    
    $uid = intval($_GET['uid'] ?? 0);
    if ($uid <= 0) {
        echo json_encode(['status' => 0, 'msg' => '用户未登录']);
        exit;
    }
    
    $startDate = trim($_GET['startDate'] ?? '');
    $endDate = trim($_GET['endDate'] ?? '');
    
    if (!empty($startDate) && !empty($endDate)) {
        $list = fetchAll(
            "SELECT o.* FROM general_yuyue_order o WHERE o.uid = ? AND o.y_data >= ? AND o.y_data <= ? ORDER BY o.y_data ASC, o.id DESC",
            [$uid, $startDate, $endDate]
        );
    } else {
        $list = fetchAll(
            "SELECT o.* FROM general_yuyue_order o WHERE o.uid = ? ORDER BY o.id DESC",
            [$uid]
        );
    }
    echo json_encode(['status' => 1, 'msg' => 'success', 'data' => $list]);
}

function cancelBooking() {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $userId = intval($input['userId'] ?? 0);
    $orderId = intval($input['orderId'] ?? 0);
    
    if ($userId <= 0) {
        echo json_encode(['status' => 0, 'msg' => '用户未登录']);
        exit;
    }
    
    if ($orderId <= 0) {
        echo json_encode(['status' => 0, 'msg' => '订单ID不能为空']);
        exit;
    }
    
    $order = fetch("SELECT * FROM general_yuyue_order WHERE id = ? AND uid = ?", [$orderId, $userId]);
    
    if (!$order) {
        echo json_encode(['status' => 0, 'msg' => '订单不存在']);
        exit;
    }
    
    if ($order['status'] == 2) {
        echo json_encode(['status' => 0, 'msg' => '已完成的订单不能取消']);
        exit;
    }
    
    if ($order['status'] == 3) {
        echo json_encode(['status' => 0, 'msg' => '订单已取消']);
        exit;
    }
    
    execute(
        "UPDATE general_yuyue_order SET status = 3, cancel = 1 WHERE id = ?",
        [$orderId]
    );
    
    if ($order['y_timeid'] > 0) {
        execute(
            "UPDATE general_yuyue_date_slot SET remaining = remaining + 1 WHERE id = ?",
            [$order['y_timeid']]
        );
    }
    
    echo json_encode([
        'status' => 1,
        'msg' => '取消成功'
    ]);
}

function getBookingTimes() {
    $date = trim($_GET['date'] ?? '');
    
    if (empty($date)) {
        echo json_encode(['status' => 0, 'msg' => '请选择日期']);
        exit;
    }
    
    $currentTime = date('H:i');
    $today = date('Y-m-d');
    
    $list = fetchAll(
        "SELECT ds.id, ds.start_time, ds.end_time, ds.number, ds.status,
                COALESCE(booked.count, 0) AS booked_count,
                ds.number - COALESCE(booked.count, 0) AS remaining
         FROM general_yuyue_date_slot ds
         LEFT JOIN (
             SELECT y_timeid, COUNT(*) AS count
             FROM general_yuyue_order
             WHERE y_data = ? AND status != 3 AND cancel != 1
             GROUP BY y_timeid
         ) booked ON ds.id = booked.y_timeid
         WHERE ds.date = ? AND ds.status = 1
         ORDER BY ds.start_time ASC",
        [$date, $date]
    );
    
    $formattedList = [];
    
    foreach ($list as $item) {
        $isPast = false;
        if ($date == $today && strcmp($item['start_time'], $currentTime) < 0) {
            $isPast = true;
        } elseif ($date < $today) {
            $isPast = true;
        }
        
        if ($isPast) {
            continue;
        }
        
        if ($item['remaining'] <= 0) {
            continue;
        }
        
        $formattedList[] = [
            'id' => $item['id'],
            'name' => $item['start_time'] . '-' . $item['end_time'],
            'start_time' => $item['start_time'],
            'end_time' => $item['end_time'],
            'number' => $item['number'],
            'remaining' => $item['remaining']
        ];
    }
    
    echo json_encode(['status' => 1, 'msg' => 'success', 'data' => $formattedList]);
}
