<?php
/**
 * 系统设置
 */
$pageTitle = '系统设置';
require_once __DIR__ . '/../includes/header.php';

$tab = $_GET['tab'] ?? 'site';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 修改密码
    if (!empty($_POST['old_password'])) {
        $admin = currentAdmin();
        $row = fetch("SELECT * FROM general_admin WHERE id=?", [$admin['id']]);
        $newPwd = $_POST['new_password'] ?? '';
        $cfPwd  = $_POST['cf_password'] ?? '';
        if (md5($_POST['old_password']) !== $row['password']) {
            flash('error', '原密码不正确');
        } elseif (strlen($newPwd) < 6) {
            flash('error', '新密码至少 6 位');
        } elseif ($newPwd !== $cfPwd) {
            flash('error', '两次输入的新密码不一致');
        } else {
            execute("UPDATE general_admin SET password=? WHERE id=?", [md5($newPwd), $admin['id']]);
            writeLog('管理员修改密码');
            flash('success', '密码修改成功');
        }
        redirect('?p=setting&tab=password');
    }

    // 保存设置
    foreach ([
        'site'   => ['app_name','app_logo','app_phone','app_address'],
        'wx'     => ['wx_appid','wx_secret'],
        'sms'    => ['sms_key'],
        'map'    => ['map_key'],
        'remind' => ['remind_msg'],
    ] as $group => $keys) {
        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                setSetting($k, trim($_POST[$k]));
            }
        }
    }
    writeLog('更新系统设置');
    flash('success', '设置已保存');
    redirect('?p=setting&tab=' . $tab);
}

$settings = loadSettings();
$activeTab = $tab;
?>
<style>
.tabs { display: flex; border-bottom: 2px solid #f0f0f0; margin-bottom: 20px; }
.tabs a { padding: 10px 20px; color: #555; border-bottom: 2px solid transparent; margin-bottom: -2px; }
.tabs a:hover { color: #1e88e5; }
.tabs a.active { color: #1e88e5; border-bottom-color: #1e88e5; font-weight: 500; }
</style>

<div class="card">
    <div class="card-header">
        <div class="card-title">⚙️ 系统设置</div>
    </div>

    <div class="tabs">
        <a href="?p=setting&tab=site"     class="<?= $tab=='site'?'active':'' ?>">站点设置</a>
        <a href="?p=setting&tab=wx"       class="<?= $tab=='wx'?'active':'' ?>">微信设置</a>
        <a href="?p=setting&tab=sms"      class="<?= $tab=='sms'?'active':'' ?>">短信设置</a>
        <a href="?p=setting&tab=map"      class="<?= $tab=='map'?'active':'' ?>">地图设置</a>
        <a href="?p=setting&tab=remind"   class="<?= $tab=='remind'?'active':'' ?>">通知模板</a>
        <a href="?p=setting&tab=password" class="<?= $tab=='password'?'active':'' ?>">修改密码</a>
    </div>

    <form method="post">
        <?php if ($tab == 'site'): ?>
            <div class="form-group">
                <label class="form-label">站点名称</label>
                <input type="text" name="app_name" class="form-control" value="<?= h($settings['app_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">站点 Logo URL</label>
                <input type="text" name="app_logo" class="form-control" value="<?= h($settings['app_logo'] ?? '') ?>" placeholder="https://...">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">客服电话</label>
                    <input type="text" name="app_phone" class="form-control" value="<?= h($settings['app_phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">公司地址</label>
                    <input type="text" name="app_address" class="form-control" value="<?= h($settings['app_address'] ?? '') ?>">
                </div>
            </div>

        <?php elseif ($tab == 'wx'): ?>
            <div class="alert alert-info">微信公众号 / 小程序的 AppID 和 AppSecret，用于微信登录和支付。</div>
            <div class="form-group">
                <label class="form-label">AppID</label>
                <input type="text" name="wx_appid" class="form-control" value="<?= h($settings['wx_appid'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">AppSecret</label>
                <input type="text" name="wx_secret" class="form-control" value="<?= h($settings['wx_secret'] ?? '') ?>">
            </div>

        <?php elseif ($tab == 'sms'): ?>
            <div class="alert alert-info">短信服务 Key（阿里云 / 腾讯云），用于发送验证码和通知短信。</div>
            <div class="form-group">
                <label class="form-label">AccessKey / API Key</label>
                <input type="text" name="sms_key" class="form-control" value="<?= h($settings['sms_key'] ?? '') ?>">
            </div>

        <?php elseif ($tab == 'map'): ?>
            <div class="alert alert-info">地图 API Key（腾讯/高德），用于显示地图和位置服务。</div>
            <div class="form-group">
                <label class="form-label">地图 Key</label>
                <input type="text" name="map_key" class="form-control" value="<?= h($settings['map_key'] ?? '') ?>">
            </div>

        <?php elseif ($tab == 'remind'): ?>
            <div class="alert alert-info">系统消息通知模板，下单成功时发送给商家。</div>
            <div class="form-group">
                <label class="form-label">通知内容</label>
                <textarea name="remind_msg" class="form-control" rows="4"><?= h($settings['remind_msg'] ?? '') ?></textarea>
            </div>

        <?php elseif ($tab == 'password'): ?>
            <div class="alert alert-warning">修改密码后需要重新登录。</div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">原密码</label>
                    <input type="password" name="old_password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label required">新密码</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>
                <div class="form-group">
                    <label class="form-label required">确认新密码</label>
                    <input type="password" name="cf_password" class="form-control" required minlength="6">
                </div>
            </div>
        <?php endif; ?>

        <?php if ($tab != 'password'): ?>
        <div class="form-actions">
            <button type="submit" class="btn">保 存</button>
            <button type="reset" class="btn btn-default">重 置</button>
        </div>
        <?php else: ?>
        <div class="form-actions">
            <button type="submit" class="btn">修 改</button>
        </div>
        <?php endif; ?>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>