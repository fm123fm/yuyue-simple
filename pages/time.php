<?php
/**
 * 预约时间管理
 */
$pageTitle = '预约时间';
require_once __DIR__ . '/../includes/header.php';

$act = $_GET['act'] ?? 'list';
$id  = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $starttime = trim($_POST['starttime'] ?? '');
    $endtime   = trim($_POST['endtime'] ?? '');
    $num       = (int)($_POST['num'] ?? 10);
    $status    = (int)($_POST['status'] ?? 1);
    $editId    = (int)($_POST['id'] ?? 0);

    if (!$starttime || !$endtime) { flash('error', '请填写开始和结束时间'); }
    elseif (strcmp($starttime, $endtime) >= 0) { flash('error', '结束时间必须大于开始时间'); }
    else {
        if ($editId) {
            $oldRow = fetch("SELECT number, remaining FROM general_yuyue_time WHERE id=?", [$editId]);
            $diff = $num - $oldRow['number'];
            $newRemaining = max(0, $oldRow['remaining'] + $diff);
            
            execute("UPDATE general_yuyue_time SET p_val=?, t_val=?, number=?, remaining=?, status=? WHERE id=?",
                [$starttime, $endtime, $num, $newRemaining, $status, $editId]);
            writeLog("修改预约时间 id={$editId}");
            flash('success', '修改成功');
        } else {
            execute("INSERT INTO general_yuyue_time (p_val, t_val, number, remaining, status) VALUES (?, ?, ?, ?, ?)",
                [$starttime, $endtime, $num, $num, $status]);
            writeLog("添加预约时间 " . $starttime . '-' . $endtime);
            flash('success', '添加成功');
        }
        redirect('?p=time');
    }
}

if ($act === 'del') {
    $row = fetch("SELECT * FROM general_yuyue_time WHERE id=?", [$id]);
    if ($row) {
        execute("DELETE FROM general_yuyue_time WHERE id=?", [$id]);
        writeLog("删除预约时间 id={$id}");
        flash('success', '已删除');
    }
    redirect('?p=time');
}

if ($act === 'edit' || $act === 'add') {
    $row = ['id'=>0,'p_val'=>'','t_val'=>'','number'=>10,'remaining'=>10,'status'=>1];
    if ($act === 'edit') {
        $row = fetch("SELECT * FROM general_yuyue_time WHERE id=?", [$id]);
        if (!$row) { flash('error', '记录不存在'); redirect('?p=time'); }
    }
    ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title"><?= $act === 'edit' ? '编辑预约时间' : '新增预约时间' ?></div>
            <a href="?p=time" class="btn btn-default btn-sm">返回列表</a>
        </div>
        <form method="post">
            <input type="hidden" name="id" value="<?= $row['id'] ?>">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required">开始时间</label>
                    <input type="time" name="starttime" class="form-control" required value="<?= h($row['p_val']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label required">结束时间</label>
                    <input type="time" name="endtime" class="form-control" required value="<?= h($row['t_val']) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">可预约人数</label>
                    <input type="number" name="num" class="form-control" value="<?= $row['number'] ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">状态</label>
                    <select name="status" class="form-control">
                        <option value="1" <?= $row['status']==1?'selected':'' ?>>启用</option>
                        <option value="0" <?= $row['status']==0?'selected':'' ?>>禁用</option>
                    </select>
                </div>
            </div>
            <?php if ($act === 'edit'): ?>
            <div class="form-row" style="background:#f8f9fa;padding:20px;border-radius:8px;">
                <div class="form-group">
                    <label class="form-label">当前剩余可预约数</label>
                    <input type="number" class="form-control" value="<?= $row['remaining'] ?>" readonly>
                </div>
            </div>
            <?php endif; ?>
            <div class="form-actions">
                <button type="submit" class="btn">保 存</button>
                <a href="?p=time" class="btn btn-default">取 消</a>
            </div>
        </form>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$list = fetchAll("SELECT * FROM general_yuyue_time ORDER BY p_val ASC");
?>
<div class="card">
    <div class="card-header">
        <div class="card-title">⏰ 预约时间管理</div>
        <a href="?p=time&act=add" class="btn btn-success btn-sm">+ 新增时间段</a>
    </div>

    <table class="table">
        <thead>
        <tr>
            <th width="60">ID</th>
            <th width="140">开始时间</th>
            <th width="140">结束时间</th>
            <th width="100">可预约数</th>
            <th width="100">剩余可预约</th>
            <th width="80">状态</th>
            <th width="160">操作</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$list): ?>
            <tr><td colspan="7" style="text-align:center;color:#999;padding:30px;">暂无数据</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><?= $r['id'] ?></td>
                <td><?= h($r['p_val']) ?></td>
                <td><?= h($r['t_val']) ?></td>
                <td><?= $r['number'] ?></td>
                <td>
                    <?php if ($r['remaining'] <= 0): ?>
                    <span style="color:#ff4d4f;font-weight:bold;">已满</span>
                    <?php else: ?>
                    <?= $r['remaining'] ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($r['status']==1): ?><span class="tag tag-success">启用</span>
                    <?php else: ?><span class="tag tag-default">禁用</span><?php endif; ?>
                </td>
                <td class="actions">
                    <a href="?p=time&act=edit&id=<?= $r['id'] ?>">编辑</a>
                    <a href="?p=time&act=del&id=<?= $r['id'] ?>" data-confirm="确定要删除该时间段吗？">删除</a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
