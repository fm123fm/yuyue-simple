<?php
/**
 * 预约订单管理
 */
$pageTitle = '预约订单';
require_once __DIR__ . '/../includes/header.php';

$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);

if ($act === 'del') {
    $row = fetch("SELECT * FROM general_yuyue_order WHERE id=?", [$id]);
    if ($row) {
        execute("DELETE FROM general_yuyue_order WHERE id=?", [$id]);
        writeLog("删除订单 id={$id}");
        flash('success', '已删除');
    }
    redirect('?p=order');
}

if ($act === 'confirm') {
    $row = fetch("SELECT * FROM general_yuyue_order WHERE id=?", [$id]);
    if ($row) {
        execute("UPDATE general_yuyue_order SET status=1 WHERE id=?", [$id]);
        writeLog("确认订单 id={$id}");
        flash('success', '订单已确认');
    }
    redirect('?p=order');
}

if ($act === 'finish') {
    $row = fetch("SELECT * FROM general_yuyue_order WHERE id=?", [$id]);
    if ($row) {
        execute("UPDATE general_yuyue_order SET status=2 WHERE id=?", [$id]);
        writeLog("完成订单 id={$id}");
        flash('success', '订单已完成');
    }
    redirect('?p=order');
}

if ($act === 'cancel') {
    $row = fetch("SELECT * FROM general_yuyue_order WHERE id=?", [$id]);
    if ($row) {
        execute("UPDATE general_yuyue_order SET status=3 WHERE id=?", [$id]);
        writeLog("取消订单 id={$id}");
        flash('success', '订单已取消');
    }
    redirect('?p=order');
}

if ($act === 'info') {
    $row = fetch("SELECT o.*, u.nick as user_name 
                  FROM general_yuyue_order o
                  LEFT JOIN general_user_list u ON u.id=o.uid
                  WHERE o.id=?", [$id]);
    if (!$row) { flash('error','订单不存在'); redirect('?p=order'); }
    $statusMap = [0=>'预约中',1=>'已确认',2=>'已完成',3=>'已取消'];
    $statusTag = [0=>'warning',1=>'info',2=>'success',3=>'default'];
    ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title">📄 订单详情</div>
            <a href="?p=order" class="btn btn-default btn-sm">返回列表</a>
        </div>
        <table class="table" style="max-width:600px;">
            <tr><th width="140">订单号</th><td><?= h($row['pay_order']) ?></td></tr>
            <tr><th>状态</th><td><span class="tag tag-<?= $statusTag[$row['status']] ?>"><?= $statusMap[$row['status']] ?></span></td></tr>
            <tr><th>用户昵称</th><td><?= h($row['user_name'] ?: '-') ?></td></tr>
            <tr><th>联系人</th><td><?= h($row['name']) ?></td></tr>
            <tr><th>联系电话</th><td><?= h($row['phone']) ?></td></tr>
            <tr><th>预约日期</th><td><?= h($row['y_data']) ?></td></tr>
            <tr><th>预约时间</th><td><?= h($row['y_time']) ?></td></tr>
            <tr><th>备注</th><td><?= h($row['y_timeid'] ?: '无') ?></td></tr>
            <tr><th>下单时间</th><td><?= $row['addtime'] ?></td></tr>
        </table>
        <div class="form-actions">
            <?php if ($row['status'] == 0): ?>
                <a href="?p=order&act=confirm&id=<?= $row['id'] ?>" class="btn btn-success" data-confirm="确定要确认此订单吗？">确认订单</a>
                <a href="?p=order&act=cancel&id=<?= $row['id'] ?>" class="btn btn-warning" data-confirm="确定要取消此订单吗？">取消订单</a>
            <?php elseif ($row['status'] == 1): ?>
                <a href="?p=order&act=finish&id=<?= $row['id'] ?>" class="btn btn-success" data-confirm="确定要标记完成吗？">标记完成</a>
                <a href="?p=order&act=cancel&id=<?= $row['id'] ?>" class="btn btn-warning" data-confirm="确定要取消此订单吗？">取消订单</a>
            <?php elseif ($row['status'] == 2): ?>
                <span class="tag tag-success">订单已完成</span>
            <?php elseif ($row['status'] == 3): ?>
                <span class="tag tag-error">订单已取消</span>
            <?php endif; ?>
            <a href="?p=order&act=del&id=<?= $row['id'] ?>" class="btn btn-danger" data-confirm="确定要删除此订单吗？">删除订单</a>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$keyword  = trim($_GET['keyword'] ?? '');
$status   = $_GET['status'] ?? '';
$pageNum  = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 15;
$where = '1=1'; $params = [];
if ($keyword) { $where .= ' AND (o.pay_order LIKE ? OR o.name LIKE ? OR o.phone LIKE ?)'; $params = array_merge($params, ["%$keyword%","%$keyword%","%$keyword%"]); }
if ($status !== '' && $status !== null) { $where .= ' AND o.status = ?'; $params[] = (int)$status; }

$count = fetch("SELECT COUNT(*) AS c FROM general_yuyue_order o WHERE $where", $params)['c'];
$totalPages = max(1, (int)ceil($count / $pageSize));
$pageNum = min($pageNum, $totalPages);
$offset = ($pageNum - 1) * $pageSize;

$list = fetchAll("SELECT o.*, u.nick as user_name, l.title as item_name, l.img as item_img
                  FROM general_yuyue_order o
                  LEFT JOIN general_user_list u ON u.id=o.uid
                  LEFT JOIN general_yuyue_list l ON l.id=o.list_id
                  WHERE $where ORDER BY o.id DESC LIMIT $pageSize OFFSET $offset", $params);

$statusMap = [0=>'预约中',1=>'已确认',2=>'已完成',3=>'已取消'];
$statusTag = [0=>'warning',1=>'info',2=>'success',3=>'default'];
?>
<div class="card">
    <div class="card-header">
        <div class="card-title">📑 预约订单管理</div>
        <div style="color:#888;font-size:13px;">共 <b><?= $count ?></b> 笔预约订单</div>
    </div>

    <form class="toolbar" method="get">
        <input type="hidden" name="p" value="order">
        <div class="search-form">
            <input type="text" name="keyword" placeholder="订单号/姓名/手机" value="<?= h($keyword) ?>">
            <select name="status">
                <option value="">全部状态</option>
                <option value="0" <?= $status==='0'?'selected':'' ?>>预约中</option>
                <option value="1" <?= $status==='1'?'selected':'' ?>>已确认</option>
                <option value="2" <?= $status==='2'?'selected':'' ?>>已完成</option>
                <option value="3" <?= $status==='3'?'selected':'' ?>>已取消</option>
            </select>
            <button class="btn btn-sm">搜索</button>
        </div>
    </form>

    <table class="table">
        <thead>
        <tr>
            <th width="60">ID</th>
            <th width="80">图片</th>
            <th>订单号</th>
            <th>项目名称</th>
            <th>用户昵称</th>
            <th>联系人</th>
            <th>手机号</th>
            <th>预约日期</th>
            <th>预约时间</th>
            <th width="80">状态</th>
            <th width="140">下单时间</th>
            <th width="180">操作</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="12" style="text-align:center;color:#999;padding:30px;">暂无数据</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td>
                    <?php if ($r['item_img']): ?>
                        <img src="<?= h($r['item_img']) ?>" alt="" style="width:50px;height:50px;object-fit:cover;border-radius:4px;">
                    <?php else: ?>
                        <span style="color:#999;font-size:12px;">无图片</span>
                    <?php endif; ?>
                </td>
                <td><?= h($r['pay_order']) ?></td>
                <td><?= h($r['item_name'] ?: '-') ?></td>
                <td><?= h($r['user_name'] ?: '-') ?></td>
                <td><?= h($r['name']) ?></td>
                <td><?= h($r['phone']) ?></td>
                <td><?= $r['y_data'] ?></td>
                <td><?= h($r['y_time']) ?></td>
                <td><span class="tag tag-<?= $statusTag[$r['status']] ?>"><?= $statusMap[$r['status']] ?></span></td>
                <td><?= $r['addtime'] ?></td>
                <td class="actions">
                    <a href="?p=order&act=info&id=<?= $r['id'] ?>">详情</a>
                    <?php if ($r['status'] == 0): ?>
                        <a href="?p=order&act=confirm&id=<?= $r['id'] ?>" data-confirm="确定要确认此订单吗？">确认</a>
                        <a href="?p=order&act=cancel&id=<?= $r['id'] ?>" data-confirm="确定要取消此订单吗？">取消</a>
                    <?php elseif ($r['status'] == 1): ?>
                        <a href="?p=order&act=finish&id=<?= $r['id'] ?>" data-confirm="确定要标记完成吗？">完成</a>
                        <a href="?p=order&act=cancel&id=<?= $r['id'] ?>" data-confirm="确定要取消此订单吗？">取消</a>
                    <?php endif; ?>
                    <a href="?p=order&act=del&id=<?= $r['id'] ?>" data-confirm="确定要删除此订单吗？">删除</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php
        $baseUrl = '?p=order&keyword=' . urlencode($keyword) . '&status=' . urlencode($status);
        if ($pageNum > 1) echo '<a href="'.$baseUrl.'&page='.($pageNum-1).'">上一页</a>';
        else echo '<span class="disabled">上一页</span>';
        for ($i = 1; $i <= $totalPages; $i++) {
            if ($i == $pageNum) echo '<span class="current">'.$i.'</span>';
            elseif (abs($i - $pageNum) < 5 || $i == 1 || $i == $totalPages) echo '<a href="'.$baseUrl.'&page='.$i.'">'.$i.'</a>';
            elseif (abs($i - $pageNum) == 5) echo '<span>...</span>';
        }
        if ($pageNum < $totalPages) echo '<a href="'.$baseUrl.'&page='.($pageNum+1).'">下一页</a>';
        else echo '<span class="disabled">下一页</span>';
        ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>