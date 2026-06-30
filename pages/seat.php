<?php
/**
 * 预约座位管理
 */
$pageTitle = '预约座位';
require_once __DIR__ . '/../includes/header.php';

$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);
$items = fetchAll("SELECT id, title FROM general_yuyue_list WHERE status=1 ORDER BY id DESC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $listid = (int)($_POST['listid'] ?? 0);
    $title  = trim($_POST['title'] ?? '');
    $paiid  = (int)($_POST['paiid'] ?? 0);
    $status = (int)($_POST['status'] ?? 1);
    $editId = (int)($_POST['id'] ?? 0);

    if (!$listid) { flash('error', '请选择预约项目'); }
    elseif (!$title) { flash('error', '请填写座位号'); }
    else {
        if ($editId) {
            execute("UPDATE general_yuyue_seat SET listid=?, title=?, paiid=?, status=? WHERE id=?",
                [$listid, $title, $paiid, $status, $editId]);
            writeLog("修改预约座位 id={$editId}");
            flash('success', '修改成功');
        } else {
            execute("INSERT INTO general_yuyue_seat (listid, title, paiid, status) VALUES (?, ?, ?, ?)",
                [$listid, $title, $paiid, $status]);
            writeLog("添加预约座位 {$title}");
            flash('success', '添加成功');
        }
        redirect('?p=seat');
    }
}

if ($act === 'del') {
    $row = fetch("SELECT * FROM general_yuyue_seat WHERE id=?", [$id]);
    if ($row) {
        execute("DELETE FROM general_yuyue_seat WHERE id=?", [$id]);
        writeLog("删除预约座位 id={$id}");
        flash('success', '已删除');
    }
    redirect('?p=seat');
}

if ($act === 'edit' || $act === 'add') {
    $row = ['id'=>0,'listid'=>0,'title'=>'','paiid'=>0,'status'=>1];
    if ($act === 'edit') {
        $row = fetch("SELECT * FROM general_yuyue_seat WHERE id=?", [$id]);
        if (!$row) { flash('error', '记录不存在'); redirect('?p=seat'); }
    }
    ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?= $act === 'edit' ? '编辑预约座位' : '新增预约座位' ?></div>
            <a href="?p=seat" class="btn btn-default btn-sm">返回列表</a>
        </div>
        <form method="post">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">所属预约项目</label>
                    <select name="listid" class="form-control" required>
                        <option value="">请选择</option>
                        <?php foreach ($items as $i): ?>
                            <option value="<?= $i['id'] ?>" <?= $row['listid']==$i['id']?'selected':'' ?>><?= h($i['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label required">座位号</label>
                    <input type="text" name="title" class="form-control" required value="<?= h($row['title']) ?>" placeholder="如：A1、101">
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
                <a href="?p=seat" class="btn btn-default">取 消</a>
            </div>
        </form>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$itemId = (int)($_GET['listid'] ?? 0);
$where = '1=1'; $params = [];
if ($itemId) { $where .= ' AND s.listid = ?'; $params[] = $itemId; }
$list = fetchAll("SELECT s.*, l.title AS item_title FROM general_yuyue_seat s
                  LEFT JOIN general_yuyue_list l ON l.id=s.listid
                  WHERE $where ORDER BY s.listid DESC, s.paiid ASC, s.id ASC", $params);
?>
<div class="card">
    <div class="card-header">
        <div class="card-title">💺 预约座位管理</div>
        <a href="?p=seat&act=add" class="btn btn-success btn-sm">+ 新增座位</a>
    </div>

    <form class="toolbar" method="get">
        <input type="hidden" name="p" value="seat">
        <div class="search-form">
            <select name="listid">
                <option value="0">全部项目</option>
                <?php foreach ($items as $i): ?>
                    <option value="<?= $i['id'] ?>" <?= $itemId==$i['id']?'selected':'' ?>><?= h($i['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm">筛选</button>
        </div>
    </form>

    <table class="table">
        <thead>
        <tr>
            <th width="60">ID</th>
            <th>所属项目</th>
            <th width="120">座位号</th>
            <th width="80">排序</th>
            <th width="80">状态</th>
            <th width="160">操作</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="6" style="text-align:center;color:#999;padding:30px;">暂无数据</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><?= h($r['item_title']) ?></td>
                <td><b><?= h($r['title']) ?></b></td>
                <td><?= $r['paiid'] ?></td>
                <td>
                    <?php if ($r['status']==1): ?><span class="tag tag-success">启用</span>
                    <?php else: ?><span class="tag tag-default">禁用</span><?php endif; ?>
                </td>
                <td class="actions">
                    <a href="?p=seat&act=edit&id=<?= $r['id'] ?>">编辑</a>
                    <a href="?p=seat&act=del&id=<?= $r['id'] ?>" data-confirm="确定要删除该座位吗？">删除</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>