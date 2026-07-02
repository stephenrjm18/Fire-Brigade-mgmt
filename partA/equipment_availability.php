<?php
require_once '../db.php';
requireLogin();
$msg = '';
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM equipment_availability WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'equipment_availability', $did, 'Record deleted');
    $msg='Record deleted successfully.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO equipment_availability (equipment_type, quantity, location, manufacture_date, expiry_date, condition_status, last_checked) VALUES (?,?,?,?,?,?,?)")
        ->execute([$_POST['equipment_type'],$_POST['quantity'],$_POST['location'],$_POST['manufacture_date']?:null,$_POST['expiry_date'],$_POST['condition_status'],$_POST['last_checked']?:null]);
    $msg = 'Equipment record added.';
}
$records = $pdo->query("SELECT * FROM equipment_availability ORDER BY expiry_date ASC")->fetchAll(PDO::FETCH_ASSOC);
$condColors = ['Good'=>'badge-success','Fair'=>'badge-warning','Needs Replacement'=>'badge-danger'];
$today = new DateTime();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Equipment Availability — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>🧯 Equipment Availability</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="form-card">
        <h3>Add Equipment Record</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Equipment Type *</label>
                    <select name="equipment_type" required>
                        <option>Fire Extinguisher</option>
                        <option>Dry Chemical Powder</option>
                        <option>CO2 Type A</option>
                        <option>CO2 Type B</option>
                        <option>CO2 Type C</option>
                        <option>Mechanical Foam</option>
                    </select>
                </div>
                <div class="form-group"><label>Quantity *</label><input type="number" name="quantity" min="1" required></div>
                <div class="form-group"><label>Location / Post</label><input type="text" name="location" placeholder="e.g. Block A, Gate 2"></div>
                <div class="form-group"><label>Manufacture Date</label><input type="date" name="manufacture_date"></div>
                <div class="form-group"><label>Expiry Date *</label><input type="date" name="expiry_date" required></div>
                <div class="form-group"><label>Condition</label>
                    <select name="condition_status"><option>Good</option><option>Fair</option><option>Needs Replacement</option></select>
                </div>
                <div class="form-group"><label>Last Checked Date</label><input type="date" name="last_checked"></div>
            </div>
            <button type="submit" class="btn-primary">+ Add Equipment</button>
        </form>
    </div>

    <div class="table-card">
        <div class="table-header"><h3>Equipment Inventory (<?= count($records) ?> entries)</h3><div style="display:flex;gap:8px;"><a href="../export.php?table=equipment_availability" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div></div>
        <?php if (empty($records)): ?><p class="empty-msg">No equipment records.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Equipment Type</th><th>Qty</th><th>Location</th><th>Mfg Date</th><th>Expiry Date</th><th>Days to Expiry</th><th>Condition</th><th>Last Checked</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i=>$r):
                $expiry = new DateTime($r['expiry_date']);
                $diff = $today->diff($expiry);
                $days = $expiry >= $today ? $diff->days : -$diff->days;
                $expiryClass = $days < 0 ? 'expiry-warn' : ($days <= 30 ? 'expiry-warn' : 'expiry-ok');
                $expiryText = $days < 0 ? 'Expired ('.$diff->days.' days ago)' : ($days === 0 ? 'Today!' : $days.' days');
            ?>
            <tr>
                <td><?=$i+1?></td>
                <td><?= htmlspecialchars($r['equipment_type']) ?></td>
                <td><?= $r['quantity'] ?></td>
                <td><?= htmlspecialchars((isset($r['location']) ? $r['location'] : '-')) ?></td>
                <td><?= $r['manufacture_date'] ? date('d M Y', strtotime($r['manufacture_date'])) : '-' ?></td>
                <td><?= date('d M Y', strtotime($r['expiry_date'])) ?></td>
                <td class="<?= $expiryClass ?>"><?= $expiryText ?></td>
                <td><span class="badge <?= (isset($condColors[$r['condition_status']]) ? $condColors[$r['condition_status']] : 'badge-secondary') ?>"><?= $r['condition_status'] ?></span></td>
                <td><?= $r['last_checked'] ? date('d M Y', strtotime($r['last_checked'])) : '-' ?></td>
                <td style="white-space:nowrap;"><a href="edit.php?table=equipment_availability&id=<?=$r['id']?>&back=equipment_availability.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?=$r['id']?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script src="../assets/js/main.js"></script>
</body></html>
