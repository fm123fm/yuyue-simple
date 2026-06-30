<?php
/**
 * 用户管理
 */
$pageTitle = '用户管理';
require_once __DIR__ . '/../includes/header.php';

$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);

if ($act === 'del') {
    execute("DELETE FROM general_user_list WHERE id=?", [$id]);
    writeLog("删除用户 id={$id}");
    flash('success', '已删除');
    redirect('?p=user');
}

if ($act === 'toggle') {
    $row = fetch("SELECT * FROM general_user_list WHERE id=?", [$id]);
    if ($row) {
        $newStatus = $row['status'] == 1 ? 0 : 1;
        execute("UPDATE general_user_list SET status=? WHERE id=?", [$newStatus, $id]);
        writeLog(($newStatus ? '启用' : '禁用') . "用户 id={$id}");
        flash('success', '已更新');
    }
    redirect('?p=user');
}

if ($act === 'info') {
    $row = fetch("SELECT u.*, 
                  (SELECT COUNT(*) FROM general_yuyue_order WHERE uid=u.id) AS order_count,
                  (SELECT SUM(money) FROM general_yuyue_order WHERE uid=u.id) AS total_spent,
                  (SELECT phone FROM general_yuyue_order WHERE uid=u.id ORDER BY id DESC LIMIT 1) AS last_phone,
                  (SELECT name FROM general_yuyue_order WHERE uid=u.id ORDER BY id DESC LIMIT 1) AS last_name,
                  (SELECT y_data FROM general_yuyue_order WHERE uid=u.id ORDER BY id DESC LIMIT 1) AS last_order_date
                  FROM general_user_list u WHERE u.id=?", [$id]);
    if (!$row) { flash('error','用户不存在'); redirect('?p=user'); }
    ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title">📄 用户详情</div>
            <a href="?p=user" class="btn btn-default btn-sm">返回列表</a>
        </div>
        <table class="table" style="max-width:600px;">
            <tr><th width="140">用户ID</th><td><?= $row['id'] ?></td></tr>
            <tr><th>头像</th><td>
                <?php if ($row['headimg'] && strpos($row['headimg'], 'http://tmp/') !== 0): ?>
                    <img src="<?= h($row['headimg']) ?>" style="width:80px;height:80px;border-radius:50%;object-fit:cover;" onerror="this.style.display='none';this.parentNode.innerHTML='<div style=width:80px;height:80px;border-radius:50%;background:#1e88e5;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:30px;><?= mb_substr($row['nick'] ?? '用', 0, 1) ?></div>'">
                <?php else: ?>
                    <div style="width:80px;height:80px;border-radius:50%;background:#1e88e5;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:30px;"><?= mb_substr($row['nick'] ?? '用', 0, 1) ?></div>
                <?php endif; ?>
            </td></tr>
            <tr><th>昵称</th><td><?= h($row['nick']) ?></td></tr>
            <tr><th>OpenID</th><td><code style="font-size:11px;word-break:break-all;"><?= h($row['openid']) ?></code></td></tr>
            <tr><th>手机号</th><td><?= h($row['last_phone'] ?: '-') ?></td></tr>
            <tr><th>订单数</th><td><?= $row['order_count'] ?> 笔</td></tr>
            <tr><th>累计消费</th><td><?= $row['total_spent'] ? '¥' . number_format($row['total_spent'], 2) : '¥0.00' ?></td></tr>
            <tr><th>最近预约</th><td><?= $row['last_order_date'] ?: '-' ?></td></tr>
            <tr><th>状态</th><td><?= $row['status']==1 ? '<span class="tag tag-success">正常</span>' : '<span class="tag tag-error">已禁用</span>' ?></td></tr>
            <tr><th>注册时间</th><td><?= $row['addtime'] ? date('Y-m-d H:i:s', strtotime($row['addtime'])) : '-' ?></td></tr>
        </table>
        <div class="form-actions">
            <a href="?p=user&act=toggle&id=<?= $row['id'] ?>" class="btn btn-warning" data-confirm="确定要切换该用户状态吗？">
                <?= $row['status']==1 ? '禁用用户' : '启用用户' ?>
            </a>
            <a href="?p=user&act=del&id=<?= $row['id'] ?>" class="btn btn-danger" data-confirm="确定要删除该用户吗？">删除用户</a>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$keyword = trim($_GET['keyword'] ?? '');
$where = '1=1'; $params = [];
if ($keyword) { $where .= ' AND (nick LIKE ?)'; $params = ["%$keyword%"]; }

$list = fetchAll("SELECT u.*, 
                  (SELECT COUNT(*) FROM general_yuyue_order WHERE uid=u.id) AS order_count,
                  (SELECT phone FROM general_yuyue_order WHERE uid=u.id ORDER BY id DESC LIMIT 1) AS last_phone,
                  (SELECT y_data FROM general_yuyue_order WHERE uid=u.id ORDER BY id DESC LIMIT 1) AS last_order_date,
                  (SELECT SUM(money) FROM general_yuyue_order WHERE uid=u.id) AS total_spent
                  FROM general_user_list u WHERE $where ORDER BY u.id DESC", $params);
?>
<div class="card">
    <div class="card-header">
        <div class="card-title">👥 用户管理</div>
        <div style="color:#888;font-size:13px;">共 <?= count($list) ?> 个用户</div>
    </div>

    <form class="toolbar" method="get">
        <input type="hidden" name="p" value="user">
        <div class="search-form">
            <input type="text" name="keyword" placeholder="昵称" value="<?= h($keyword) ?>">
            <button class="btn btn-sm">搜索</button>
        </div>
    </form>

    <table class="table">
        <thead>
        <tr>
            <th width="60">ID</th>
            <th width="80">头像</th>
            <th>昵称</th>
            <th>手机号</th>
            <th width="80">订单数</th>
            <th width="100">累计消费</th>
            <th width="80">状态</th>
            <th width="140">注册时间</th>
            <th width="140">操作</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="9" style="text-align:center;color:#999;padding:30px;">暂无数据</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td>
                    <?php if ($r['headimg'] && strpos($r['headimg'], 'http://tmp/') !== 0): ?>
                        <img src="<?= h($r['headimg']) ?>" class="img-thumb" style="border-radius:50%;width:50px;height:50px;object-fit:cover;" onerror="this.style.display='none';this.parentNode.innerHTML='<span style=color:#999;font-size:12px;>无效</span>'">
                    <?php else: ?>
                        <div style="width:50px;height:50px;border-radius:50%;background:#1e88e5;color:#fff;display:flex;align-items:center;justify-content:center;font-size:20px;"><?= mb_substr($r['nick'] ?? '用', 0, 1) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= h($r['nick']) ?></td>
                <td><?= h($r['last_phone'] ?: '-') ?></td>
                <td><?= $r['order_count'] ?> 笔</td>
                <td><?= $r['total_spent'] ? '¥' . number_format($r['total_spent'], 2) : '¥0.00' ?></td>
                <td>
                    <?php if ($r['status']==1): ?><span class="tag tag-success">正常</span>
                    <?php else: ?><span class="tag tag-error">已禁用</span><?php endif; ?>
                </td>
                <td><?= $r['addtime'] ? date('Y-m-d H:i', strtotime($r['addtime'])) : '-' ?></td>
                <td class="actions">
                    <a href="?p=user&act=info&id=<?= $r['id'] ?>">详情</a>
                    <a href="?p=user&act=toggle&id=<?= $r['id'] ?>" data-confirm="确定要切换该用户状态吗？">
                        <?= $r['status']==1 ? '禁用' : '启用' ?>
                    </a>
                    <a href="?p=user&act=del&id=<?= $r['id'] ?>" data-confirm="确定要删除该用户吗？">删除</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>