<?php
require_once '../db.php';
requireLogin();
$msg = '';
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM inspection_schedule WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'inspection_schedule', $did, 'Record deleted');
    $msg='Record deleted successfully.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO inspection_schedule (inspection_date, area_inspected, inspected_by, status, remarks, next_inspection_date) VALUES (?,?,?,?,?,?)")
        ->execute([$_POST['inspection_date'],$_POST['area_inspected'],$_POST['inspected_by'],$_POST['status'],$_POST['remarks'],$_POST['next_inspection_date']?:null]);
    $msg = 'Inspection record added.';
}
$records = $pdo->query("SELECT * FROM inspection_schedule ORDER BY inspection_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$statusColors = ['Scheduled'=>'badge-info','Completed'=>'badge-success','Pending'=>'badge-warning'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inspection Schedule — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>📋 Fire Inspection Schedule</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="form-card">
        <h3>Add Inspection Record</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Inspection Date *</label><input type="date" name="inspection_date" required></div>
                <div class="form-group"><label>Area Inspected *</label><input type="text" name="area_inspected" placeholder="e.g. Block A, Workshop 3" required></div>
                <div class="form-group"><label>Inspected By</label><input type="text" name="inspected_by" placeholder="Officer name"></div>
                <div class="form-group"><label>Status</label>
                    <select name="status"><option>Scheduled</option><option>Completed</option><option>Pending</option></select>
                </div>
                <div class="form-group"><label>Next Inspection Date</label><input type="date" name="next_inspection_date"></div>
                <div class="form-group full"><label>Remarks</label><textarea name="remarks" placeholder="Observations or remarks"></textarea></div>
            </div>
            <button type="submit" class="btn-primary">+ Add Inspection</button>
        </form>
    </div>
    <div class="table-card">
        <div class="table-header"><h3>All Inspections (<?= count($records) ?>)</h3><div style="display:flex;gap:8px;"><a href="../export.php?table=inspection_schedule" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div></div>
        <?php if (empty($records)): ?><p class="empty-msg">No records yet.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Area</th><th>Inspected By</th><th>Status</th><th>Next Date</th><th>Remarks</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i=>$r): ?>
            <tr>
                <td><?=$i+1?></td>
                <td><?= date('d M Y', strtotime($r['inspection_date'])) ?></td>
                <td><?= htmlspecialchars($r['area_inspected']) ?></td>
                <td><?= htmlspecialchars((isset($r['inspected_by']) ? $r['inspected_by'] : '-')) ?></td>
                <td><span class="badge <?= (isset($statusColors[$r['status']]) ? $statusColors[$r['status']] : 'badge-secondary') ?>"><?= $r['status'] ?></span></td>
                <td><?= $r['next_inspection_date'] ? date('d M Y', strtotime($r['next_inspection_date'])) : '-' ?></td>
                <td><?= htmlspecialchars(substr((isset($r['remarks']) ? $r['remarks'] : '-'),0,50)) ?></td>
                <td style="white-space:nowrap;"><a href="edit.php?table=inspection_schedule&id=<?=$r['id']?>&back=inspection_schedule.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?=$r['id']?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
