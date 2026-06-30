<?php
/**
 * 预约分类管理
 */
$pageTitle = '预约分类';
require_once __DIR__ . '/../includes/header.php';

$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);

// 处理 POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title  = trim($_POST['title'] ?? '');
    $paiid  = (int)($_POST['paiid'] ?? 0);
    $status = (int)($_POST['status'] ?? 1);
    $editId = (int)($_POST['id'] ?? 0);

    if (!$title) {
        flash('error', '请填写分类名称');
    } else {
        if ($editId) {
            execute("UPDATE general_yuyue_class SET title=?, paiid=?, status=? WHERE id=?", [$title, $paiid, $status, $editId]);
            writeLog('修改预约分类：' . $title . ' id=' . $editId);
            flash('success', '修改成功');
        } else {
            execute("INSERT INTO general_yuyue_class (title, paiid, status, addtime) VALUES (?, ?, ?, ?)", [$title, $paiid, $status, time()]);
            $newId = lastInsertId();
            writeLog('添加预约分类：' . $title . ' id=' . $newId);
            flash('success', '添加成功');
        }
        redirect('?p=category');
    }
}

if ($act === 'del') {
    $row = fetch("SELECT * FROM general_yuyue_class WHERE id=?", [$id]);
    if ($row) {
        $cnt = fetch("SELECT COUNT(*) AS c FROM general_yuyue_list WHERE classid=?", [$id])['c'];
        if ($cnt > 0) {
            flash('error', '该分类下还有 ' . $cnt . ' 个预约项目，无法删除');
        } else {
            execute("DELETE FROM general_yuyue_class WHERE id=?", [$id]);
            writeLog('删除预约分类：' . $row['title'] . ' id=' . $id);
            flash('success', '已删除');
        }
    }
    redirect('?p=category');
}

if ($act === 'edit' || $act === 'add') {
    $row = ['id'=>0,'title'=>'','paiid'=>0,'status'=>1];
    if ($act === 'edit') {
        $row = fetch("SELECT * FROM general_yuyue_class WHERE id=?", [$id]);
        if (!$row) { flash('error', '记录不存在'); redirect('?p=category'); }
    }
    ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?= $act === 'edit' ? '编辑分类' : '新增分类' ?></div>
            <a href="?p=category" class="btn btn-default btn-sm">返回列表</a>
        </div>
        <form method="post">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">分类名称</label>
                    <input type="text" name="title" class="form-control" required value="<?= h($row['title']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">排序</label>
                    <input type="number" name="paiid" class="form-control" value="<?= $row['paiid'] ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">状态</label>
                    <select name="status" class="form-control">
                        <option value="1" <?= $row['status']==1?'selected':'' ?>>启用</option>
                        <option value="0" <?= $row['status']==0?'selected':'' ?>>禁用</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn">保 存</button>
                <a href="?p=category" class="btn btn-default">取 消</a>
            </div>
        </form>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// 列表
$keyword = trim($_GET['keyword'] ?? '');
$where = '1=1';
$params = [];
if ($keyword) { $where .= ' AND title LIKE ?'; $params[] = "%$keyword%"; }

$list = fetchAll("SELECT c.*, (SELECT COUNT(*) FROM general_yuyue_list WHERE classid=c.id) AS item_count
                  FROM general_yuyue_class c WHERE $where ORDER BY paiid DESC, id DESC", $params);
?>
<div class="card">
    <div class="card-header">
        <div class="card-title">📂 预约分类管理</div>
        <a href="?p=category&act=add" class="btn btn-success btn-sm">+ 新增分类</a>
    </div>

    <form class="toolbar" method="get">
        <input type="hidden" name="p" value="category">
        <div class="search-form">
            <input type="text" name="keyword" placeholder="分类名称" value="<?= h($keyword) ?>">
            <button class="btn btn-sm">搜索</button>
        </div>
    </form>

    <table class="table">
        <thead>
        <tr>
            <th width="60">ID</th>
            <th>分类名称</th>
            <th width="120">关联项目</th>
            <th width="80">排序</th>
            <th width="80">状态</th>
            <th width="100">添加时间</th>
            <th width="180">操作</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="7" style="text-align:center;color:#999;padding:30px;">暂无数据</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><?= h($r['title']) ?></td>
                <td><?= $r['item_count'] ?> 个</td>
                <td><?= $r['paiid'] ?></td>
                <td>
                    <?php if ($r['status'] == 1): ?>
                        <span class="tag tag-success">启用</span>
                    <?php else: ?>
                        <span class="tag tag-default">禁用</span>
                    <?php endif; ?>
                </td>
                <td><?= $r['addtime'] ? date('Y-m-d', $r['addtime']) : '-' ?></td>
                <td class="actions">
                    <a href="?p=category&act=edit&id=<?= $r['id'] ?>">编辑</a>
                    <a href="?p=category&act=del&id=<?= $r['id'] ?>" data-confirm="确定要删除该分类吗？">删除</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>