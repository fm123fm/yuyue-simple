<?php
// 模拟调用wxLogin函数
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('APP_PATH', __DIR__ . '/../app/');
define('CONF_PATH', __DIR__ . '/../config/');

require_once APP_PATH . 'common.php';

// 模拟GET参数
$_GET['act'] = 'user/wxLogin';
$_GET['code'] = 'test123';

$act = $_GET['act'];

switch ($act) {
    case 'user/wxLogin':
        wxLogin();
        break;
    default:
        echo json_encode(['status' => 0, 'msg' => '接口不存在']);
}

function wxLogin() {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    if (isset($_GET['code'])) {
        $input['code'] = $_GET['code'];
    }
    $code = $input['code'] ?? '';
    
    if (empty($code)) {
        echo json_encode(['status' => 0, 'msg' => 'code 不能为空']);
        exit;
    }
    
    $openid = 'wx_' . md5($code . time());
    
    $user = fetch("SELECT * FROM general_user_list WHERE openid = ?", [$openid]);
    
    if (!$user) {
        execute(
            "INSERT INTO general_user_list (openid, nick, status, addtime) VALUES (?, ?, 1, NOW())",
            [$openid, '微信用户']
        );
        $userId = getLastInsertId();
        $user = fetch("SELECT * FROM general_user_list WHERE id = ?", [$userId]);
    }
    
    $token = md5($openid . time());
    
    echo json_encode([
        'status' => 1,
        'msg' => '登录成功',
        'data' => [
            'user' => [
                'id' => $user['id'],
                'openid' => $user['openid'],
                'nick' => $user['nick'],
                'headimg' => $user['headimg'],
            ],
            'token' => $token,
        ]
    ]);
}
