<?php
require_once '../db.php';
requireLogin();
$msg = '';
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM firemen_deployment WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'firemen_deployment', $did, 'Record deleted');
    $msg='Record deleted successfully.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO firemen_deployment (fireman_name, rank, shift, deployment_date, post_location, contact_number) VALUES (?,?,?,?,?,?)")
        ->execute([$_POST['fireman_name'],$_POST['rank'],$_POST['shift'],$_POST['deployment_date'],$_POST['post_location'],$_POST['contact_number']]);
    $msg = 'Deployment record added.';
}
// Filter by date
$where = '1=1'; $params = [];
if (!empty($_GET['date'])) { $where .= ' AND deployment_date=?'; $params[] = $_GET['date']; }
if (!empty($_GET['shift'])) { $where .= ' AND shift=?'; $params[] = $_GET['shift']; }
$stmt = $pdo->prepare("SELECT * FROM firemen_deployment WHERE $where ORDER BY deployment_date DESC, shift");
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
$shiftColors = ['Morning'=>'badge-warning','Afternoon'=>'badge-info','Night'=>'badge-secondary'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Firemen Deployment — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>👷 Firemen Deployment</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="form-card">
        <h3>Add Deployment Entry</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Fireman Name *</label><input type="text" name="fireman_name" required></div>
                <div class="form-group"><label>Rank / Designation</label><input type="text" name="rank" placeholder="e.g. Leading Fireman"></div>
                <div class="form-group"><label>Shift *</label>
                    <select name="shift" required><option>Morning</option><option>Afternoon</option><option>Night</option></select>
                </div>
                <div class="form-group"><label>Deployment Date *</label><input type="date" name="deployment_date" required></div>
                <div class="form-group"><label>Post / Location</label><input type="text" name="post_location" placeholder="e.g. Gate 3, Central Fire Post"></div>
                <div class="form-group"><label>Contact Number</label><input type="text" name="contact_number" placeholder="Mobile/Ext number"></div>
            </div>
            <button type="submit" class="btn-primary">+ Add Deployment</button>
        </form>
    </div>

    <div class="filter-row">
        <div class="form-group"><label>Filter by Date</label><input type="date" id="f_date" value="<?= htmlspecialchars((isset($_GET['date']) ? $_GET['date'] : '')) ?>"></div>
        <div class="form-group"><label>Filter by Shift</label>
            <select id="f_shift">
                <option value="">All Shifts</option>
                <option value="Morning" <?=((isset($_GET['shift']) ? $_GET['shift'] : ''))=='Morning'?'selected':''?>>Morning</option>
                <option value="Afternoon" <?=((isset($_GET['shift']) ? $_GET['shift'] : ''))=='Afternoon'?'selected':''?>>Afternoon</option>
                <option value="Night" <?=((isset($_GET['shift']) ? $_GET['shift'] : ''))=='Night'?'selected':''?>>Night</option>
            </select>
        </div>
        <button class="btn-filter" onclick="applyFilter()">Apply Filter</button>
    </div>

    <div class="table-card">
        <div class="table-header"><h3>Deployment Records (<?= count($records) ?>)</h3><div style="display:flex;gap:8px;"><a href="../export.php?table=firemen_deployment" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div></div>
        <?php if (empty($records)): ?><p class="empty-msg">No deployment records.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Name</th><th>Rank</th><th>Shift</th><th>Post / Location</th><th>Contact</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i=>$r): ?>
            <tr>
                <td><?=$i+1?></td>
                <td><?= date('d M Y', strtotime($r['deployment_date'])) ?></td>
                <td><?= htmlspecialchars($r['fireman_name']) ?></td>
                <td><?= htmlspecialchars((isset($r['rank']) ? $r['rank'] : '-')) ?></td>
                <td><span class="badge <?= (isset($shiftColors[$r['shift']]) ? $shiftColors[$r['shift']] : 'badge-secondary') ?>"><?= $r['shift'] ?></span></td>
                <td><?= htmlspecialchars((isset($r['post_location']) ? $r['post_location'] : '-')) ?></td>
                <td><?= htmlspecialchars((isset($r['contact_number']) ? $r['contact_number'] : '-')) ?></td>
                <td style="white-space:nowrap;"><a href="edit.php?table=firemen_deployment&id=<?=$r['id']?>&back=firemen_deployment.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?=$r['id']?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script>
function applyFilter() {
    let url = 'firemen_deployment.php?';
    const d = document.getElementById('f_date').value;
    const s = document.getElementById('f_shift').value;
    if (d) url += 'date=' + d + '&';
    if (s) url += 'shift=' + encodeURIComponent(s);
    window.location.href = url;
}
</script>
<script src="../assets/js/main.js"></script>
</body></html>
