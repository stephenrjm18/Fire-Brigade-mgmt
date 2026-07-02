<?php
require_once '../db.php';
requireLogin();
$msg = '';
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM training_records WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'training_records', $did, 'Record deleted');
    $msg='Record deleted successfully.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO training_records (training_date, employee_name, department, employee_id, training_type, trainer_name, remarks) VALUES (?,?,?,?,?,?,?)")
        ->execute([$_POST['training_date'],$_POST['employee_name'],$_POST['department'],$_POST['employee_id'],$_POST['training_type'],$_POST['trainer_name'],$_POST['remarks']]);
    $msg = 'Training record added.';
}
$where = '1=1'; $params = [];
if (!empty($_GET['dept'])) { $where .= ' AND department LIKE ?'; $params[] = '%'.$_GET['dept'].'%'; }
$stmt = $pdo->prepare("SELECT * FROM training_records WHERE $where ORDER BY training_date DESC");
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Training Records — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>🎓 Training Records — First Aid Fire Fighting</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="form-card">
        <h3>Add Training Record</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Training Date *</label><input type="date" name="training_date" required></div>
                <div class="form-group"><label>Employee Name *</label><input type="text" name="employee_name" required></div>
                <div class="form-group"><label>Employee ID / No.</label><input type="text" name="employee_id"></div>
                <div class="form-group"><label>Department / Shop</label><input type="text" name="department"></div>
                <div class="form-group"><label>Training Type</label><input type="text" name="training_type" value="First Aid Fire Fighting"></div>
                <div class="form-group"><label>Trainer Name</label><input type="text" name="trainer_name"></div>
                <div class="form-group full"><label>Remarks</label><textarea name="remarks" placeholder="Any observations"></textarea></div>
            </div>
            <button type="submit" class="btn-primary">+ Add Training Record</button>
        </form>
    </div>
    <div class="filter-row">
        <div class="form-group"><label>Search by Department</label><input type="text" id="f_dept" value="<?= htmlspecialchars((isset($_GET['dept']) ? $_GET['dept'] : '')) ?>" placeholder="e.g. Maintenance"></div>
        <button class="btn-filter" onclick="window.location.href='training_records.php?dept='+document.getElementById('f_dept').value">Search</button>
    </div>
    <div class="table-card">
        <div class="table-header"><h3>Training Records (<?= count($records) ?>)</h3><div style="display:flex;gap:8px;"><a href="../export.php?table=training_records" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div></div>
        <?php if (empty($records)): ?><p class="empty-msg">No records yet.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Employee Name</th><th>Emp. ID</th><th>Department</th><th>Training Type</th><th>Trainer</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i=>$r): ?>
            <tr>
                <td><?=$i+1?></td>
                <td><?= date('d M Y', strtotime($r['training_date'])) ?></td>
                <td><?= htmlspecialchars($r['employee_name']) ?></td>
                <td><?= htmlspecialchars((isset($r['employee_id']) ? $r['employee_id'] : '-')) ?></td>
                <td><?= htmlspecialchars((isset($r['department']) ? $r['department'] : '-')) ?></td>
                <td><?= htmlspecialchars((isset($r['training_type']) ? $r['training_type'] : '-')) ?></td>
                <td><?= htmlspecialchars((isset($r['trainer_name']) ? $r['trainer_name'] : '-')) ?></td>
                <td style="white-space:nowrap;"><a href="edit.php?table=training_records&id=<?=$r['id']?>&back=training_records.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?=$r['id']?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
