<?php
/**
 * 后台入口文件
 */
define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');

require_once APP_PATH . 'common.php';

// 验证登录
requireLogin();

$admin = $_SESSION['admin'];

// 安全响应头
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// 路由处理
$m = $_GET['m'] ?? 'dashboard';
$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);

// 防止页面缓存 - 确保列表数据实时更新
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 根据模块加载页面
switch ($m) {
    case 'dashboard':
        // 统计数据
        $stats = [
            'today_order'    => fetchColumn("SELECT COUNT(*) FROM general_yuyue_order WHERE DATE(addtime) = CURDATE()"),
            'total_order'    => fetchColumn("SELECT COUNT(*) FROM general_yuyue_order"),
            'today_user'     => fetchColumn("SELECT COUNT(*) FROM general_user_list WHERE DATE(NOW()) = CURDATE()"),
            'total_user'     => fetchColumn("SELECT COUNT(*) FROM general_user_list"),
            'pending_order'  => fetchColumn("SELECT COUNT(*) FROM general_yuyue_order WHERE status = 2"),
            'complete_order' => fetchColumn("SELECT COUNT(*) FROM general_yuyue_order WHERE status = 3"),
        ];
        include APP_PATH . 'admin/view/dashboard.html';
        break;
        
    case 'time':
        if ($act === 'delete' && $id > 0) {
            execute("DELETE FROM general_yuyue_date_slot WHERE id = ?", [$id]);
            writeLog('删除预约时间段');
            header('Location: admin.php?m=time' . (isset($_GET['date']) ? '&date=' . urlencode($_GET['date']) : ''));
            exit;
        }
        if ($act === 'edit' || $act === 'add') {
            $row = $id > 0 ? fetch("SELECT * FROM general_yuyue_date_slot WHERE id = ?", [$id]) : null;
            $timeTemplates = fetchAll("SELECT id, p_val AS start_time, t_val AS end_time, number, status FROM general_yuyue_time WHERE status = 1 ORDER BY p_val ASC");
            $selectedDate = $_GET['date'] ?? ($row ? $row['date'] : date('Y-m-d'));
            include APP_PATH . 'admin/view/time_slot_form.html';
        } else {
            header("Cache-Control: no-cache, no-store, must-revalidate");
            header("Pragma: no-cache");
            header("Expires: 0");
            
            $selectedDate = $_GET['date'] ?? date('Y-m-d');
            $dates = [
                ['date' => date('Y-m-d'), 'label' => '今天'],
                ['date' => date('Y-m-d', strtotime('+1 day')), 'label' => '明天'],
                ['date' => date('Y-m-d', strtotime('+2 day')), 'label' => '后天']
            ];
            $list = fetchAll(
                "SELECT ds.id, ds.date, ds.time_id, ds.start_time, ds.end_time, ds.number, ds.status, ds.addtime,
                        COALESCE(booked.count, 0) AS booked_count, ds.number - COALESCE(booked.count, 0) AS remaining_real
                 FROM general_yuyue_date_slot ds
                 LEFT JOIN (
                     SELECT y_timeid, COUNT(*) AS count
                     FROM general_yuyue_order
                     WHERE y_data = ? AND status != 3 AND cancel != 1
                     GROUP BY y_timeid
                 ) booked ON ds.id = booked.y_timeid
                 WHERE ds.date = ?
                 ORDER BY ds.start_time ASC",
                [$selectedDate, $selectedDate]
            );
            include APP_PATH . 'admin/view/time.html';
        }
        break;
        
    case 'order':
        // 预约订单管理
        if ($act === 'delete' && $id > 0) {
            execute("DELETE FROM general_yuyue_order WHERE id = ?", [$id]);
            writeLog('删除预约订单');
            header('Location: admin.php?m=order');
            exit;
        }
        if ($act === 'confirm' && $id > 0) {
            execute("UPDATE general_yuyue_order SET status = 1 WHERE id = ?", [$id]);
            writeLog('确认订单');
            header('Location: admin.php?m=order');
            exit;
        }
        if ($act === 'complete' && $id > 0) {
            execute("UPDATE general_yuyue_order SET status = 2 WHERE id = ?", [$id]);
            writeLog('完成订单');
            header('Location: admin.php?m=order');
            exit;
        }
        if ($act === 'cancel' && $id > 0) {
            execute("UPDATE general_yuyue_order SET status = 3 WHERE id = ?", [$id]);
            writeLog('取消订单');
            header('Location: admin.php?m=order');
            exit;
        }
        $list = fetchAll("SELECT o.*, u.nick AS user_name FROM general_yuyue_order o LEFT JOIN general_user_list u ON o.uid = u.id ORDER BY o.id DESC");
        include APP_PATH . 'admin/view/order.html';
        break;
        
    case 'user':
        // 用户管理
        if ($act === 'delete' && $id > 0) {
            execute("DELETE FROM general_user_list WHERE id = ?", [$id]);
            writeLog('删除用户');
            header('Location: admin.php?m=user');
            exit;
        }
        if ($act === 'status' && $id > 0) {
            $status = (int)($_GET['status'] ?? 1);
            execute("UPDATE general_user_list SET status = ? WHERE id = ?", [$status, $id]);
            writeLog('更新用户状态');
            header('Location: admin.php?m=user');
            exit;
        }
        $list = fetchAll("SELECT * FROM general_user_list ORDER BY id DESC");
        include APP_PATH . 'admin/view/user.html';
        break;
        
    case 'password':
        if ($act === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            header('Content-Type: application/json');
            $oldPwd = trim($_POST['old_password'] ?? '');
            $newPwd = trim($_POST['new_password'] ?? '');
            $confirmPwd = trim($_POST['confirm_password'] ?? '');
            
            if (empty($oldPwd) || empty($newPwd) || empty($confirmPwd)) {
                echo json_encode(['status' => 0, 'msg' => '请填写完整信息']);
                exit;
            }
            
            if ($newPwd !== $confirmPwd) {
                echo json_encode(['status' => 0, 'msg' => '两次密码输入不一致']);
                exit;
            }
            
            if (strlen($newPwd) < 8 || strlen($newPwd) > 20) {
                echo json_encode(['status' => 0, 'msg' => '密码长度需8-20位']);
                exit;
            }
            
            if (!preg_match('/[a-zA-Z]/', $newPwd) || !preg_match('/[0-9]/', $newPwd)) {
                echo json_encode(['status' => 0, 'msg' => '密码需包含字母和数字']);
                exit;
            }
            
            $adminInfo = fetch("SELECT * FROM general_admin WHERE id = ?", [$admin['id']]);
            if (!$adminInfo || md5($oldPwd) !== $adminInfo['password']) {
                echo json_encode(['status' => 0, 'msg' => '当前密码错误']);
                writeLog('修改密码失败：密码错误');
                exit;
            }
            
            execute("UPDATE general_admin SET password = ? WHERE id = ?", [md5($newPwd), $admin['id']]);
            writeLog('修改密码成功');
            session_destroy();
            echo json_encode(['status' => 1, 'msg' => '密码修改成功']);
            exit;
        }
        include APP_PATH . 'admin/view/password.html';
        break;

    default:
        header('HTTP/1.0 404 Not Found');
        echo '<h1>404 - 页面不存在</h1><a href="admin.php">返回后台</a>';
}