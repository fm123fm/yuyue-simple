<?php
/**
 * 预约列表（项目）管理
 */
$pageTitle = '预约列表';
require_once __DIR__ . '/../includes/header.php';

$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);
$categories = fetchAll("SELECT * FROM general_yuyue_class WHERE status=1 ORDER BY paiid DESC, id DESC");

// POST 处理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classid = (int)($_POST['classid'] ?? 0);
    $title   = trim($_POST['title'] ?? '');
    $text    = trim($_POST['text'] ?? '');
    $img     = trim($_POST['img'] ?? '');
    $price   = (float)($_POST['price'] ?? 0);
    $paiid   = (int)($_POST['paiid'] ?? 0);
    $status  = (int)($_POST['status'] ?? 1);
    $editId  = (int)($_POST['id'] ?? 0);

    if (!$title)      { flash('error', '请填写项目名称'); }
    elseif (!$classid) { flash('error', '请选择分类'); }
    else {
        if ($editId) {
            execute("UPDATE general_yuyue_list SET classid=?, title=?, text=?, img=?, price=?, paiid=?, status=? WHERE id=?",
                [$classid, $title, $text, $img, $price, $paiid, $status, $editId]);
            writeLog('修改预约项目：' . $title . ' id=' . $editId);
            flash('success', '修改成功');
        } else {
            execute("INSERT INTO general_yuyue_list (classid, title, text, img, price, paiid, status, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$classid, $title, $text, $img, $price, $paiid, $status, time()]);
            $newId = lastInsertId();
            writeLog('添加预约项目：' . $title . ' id=' . $newId);
            flash('success', '添加成功');
        }
        redirect('?p=reservation');
    }
}

if ($act === 'del') {
    $row = fetch("SELECT * FROM general_yuyue_list WHERE id=?", [$id]);
    if ($row) {
        execute("DELETE FROM general_yuyue_list WHERE id=?", [$id]);
        execute("DELETE FROM general_yuyue_time WHERE listid=?", [$id]);
        execute("DELETE FROM general_yuyue_seat WHERE listid=?", [$id]);
        writeLog('删除预约项目：' . $row['title'] . ' id=' . $id);
        flash('success', '已删除');
    }
    redirect('?p=reservation');
}

if ($act === 'edit' || $act === 'add') {
    $row = ['id'=>0,'classid'=>0,'title'=>'','text'=>'','img'=>'','price'=>'0.00','paiid'=>0,'status'=>1];
    if ($act === 'edit') {
        $row = fetch("SELECT * FROM general_yuyue_list WHERE id=?", [$id]);
        if (!$row) { flash('error', '记录不存在'); redirect('?p=reservation'); }
    }
    ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?= $act === 'edit' ? '编辑预约项目' : '新增预约项目' ?></div>
            <a href="?p=reservation" class="btn btn-default btn-sm">返回列表</a>
        </div>
        <form method="post">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">所属分类</label>
                    <select name="classid" class="form-control" required>
                        <option value="">请选择分类</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $row['classid']==$c['id']?'selected':'' ?>><?= h($c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required">项目名称</label>
                    <input type="text" name="title" class="form-control" required value="<?= h($row['title']) ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">价格 (元)</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="<?= h($row['price']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">缩略图 URL</label>
                    <input type="text" name="img" class="form-control" value="<?= h($row['img']) ?>" placeholder="https://...">
                </div>
                <div class="form-group">
                    <label class="form-label">排序</label>
                    <input type="number" name="paiid" class="form-control" value="<?= $row['paiid'] ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">状态</label>
                    <select name="status" class="form-control">
                        <option value="1" <?= $row['status']==1?'selected':'' ?>>上架</option>
                        <option value="0" <?= $row['status']==0?'selected':'' ?>>下架</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">详细描述</label>
                <textarea name="text" class="form-control" rows="4"><?= h($row['text']) ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">保 存</button>
                <a href="?p=reservation" class="btn btn-default">取 消</a>
            </div>
        </form>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// 列表
$keyword    = trim($_GET['keyword'] ?? '');
$categoryId = (int)($_GET['classid'] ?? 0);
$where = '1=1'; $params = [];
if ($keyword)    { $where .= ' AND l.title LIKE ?'; $params[] = "%$keyword%"; }
if ($categoryId) { $where .= ' AND l.classid = ?'; $params[] = $categoryId; }

$list = fetchAll("SELECT l.*, c.title AS class_title,
    (SELECT COUNT(*) FROM general_yuyue_time WHERE listid=l.id) AS time_count,
    (SELECT COUNT(*) FROM general_yuyue_seat WHERE listid=l.id) AS seat_count,
    (SELECT COUNT(*) FROM general_yuyue_order WHERE listid=l.id) AS order_count
    FROM general_yuyue_list l LEFT JOIN general_yuyue_class c ON c.id=l.classid
    WHERE $where ORDER BY l.id DESC", $params);
?>
<div class="card">
    <div class="card-header">
        <div class="card-title">📋 预约列表（项目）</div>
        <a href="?p=reservation&act=add" class="btn btn-success btn-sm">+ 新增项目</a>
    </div>

    <form class="toolbar" method="get">
        <input type="hidden" name="p" value="reservation">
        <div class="search-form">
            <input type="text" name="keyword" placeholder="项目名称" value="<?= h($keyword) ?>">
            <select name="classid">
                <option value="0">全部分类</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $categoryId==$c['id']?'selected':'' ?>><?= h($c['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm">搜索</button>
        </div>
    </form>

    <table class="table">
        <thead>
        <tr>
            <th width="60">ID</th>
            <th width="80">图片</th>
            <th>项目名称</th>
            <th width="100">分类</th>
            <th width="80">价格</th>
            <th width="160">关联配置</th>
            <th width="80">状态</th>
            <th width="180">操作</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="8" style="text-align:center;color:#999;padding:30px;">暂无数据</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td>
                    <?php if ($r['img']): ?>
                        <img src="<?= h($r['img']) ?>" class="img-thumb">
                    <?php else: ?>
                        <span style="color:#ccc;">无图</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="font-weight:500;"><?= h($r['title']) ?></div>
                    <?php if ($r['text']): ?>
                        <div style="color:#888;font-size:12px;"><?= h(mb_substr($r['text'],0,30)) ?>...</div>
                    <?php endif; ?>
                </td>
                <td><?= h($r['class_title'] ?? '未分类') ?></td>
                <td>¥<?= number_format($r['price'], 2) ?></td>
                <td>
                    <span class="tag tag-info">时间 <?= $r['time_count'] ?></span>
                    <span class="tag tag-info">座位 <?= $r['seat_count'] ?></span>
                    <span class="tag tag-info">订单 <?= $r['order_count'] ?></span>
                </td>
                <td>
                    <?php if ($r['status']==1): ?><span class="tag tag-success">上架</span>
                    <?php else: ?><span class="tag tag-default">下架</span><?php endif; ?>
                </td>
                <td class="actions">
                    <a href="?p=reservation&act=edit&id=<?= $r['id'] ?>">编辑</a>
                    <a href="?p=reservation&act=del&id=<?= $r['id'] ?>" data-confirm="确定要删除该项目吗？将同时删除关联的时间/座位！">删除</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>