<?php
require_once '../db.php';
requireLogin();
$msg = '';
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM suggestions WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'suggestions', $did, 'Record deleted');
    $msg='Record deleted successfully.'; }
if (isset($_GET['status_update'])) {
    $pdo->prepare("UPDATE suggestions SET status=? WHERE id=?")->execute([$_GET['new_status'],(int)$_GET['status_update']]);
    $msg = 'Status updated.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO suggestions (incident_ref, suggestion_date, suggested_by, subject, description, priority, status) VALUES (?,?,?,?,?,?,?)")
        ->execute([$_POST['incident_ref'],$_POST['suggestion_date'],$_POST['suggested_by'],$_POST['subject'],$_POST['description'],$_POST['priority'],'Open']);
    $msg = 'Suggestion recorded.';
}
$records = $pdo->query("SELECT * FROM suggestions ORDER BY suggestion_date DESC")->fetchAll(PDO::FETCH_ASSOC);
$priorColors = ['High'=>'badge-danger','Medium'=>'badge-warning','Low'=>'badge-info'];
$statusColors = ['Open'=>'badge-danger','Under Review'=>'badge-warning','Implemented'=>'badge-success','Rejected'=>'badge-secondary'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Suggestions — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>💡 Suggestions &amp; Recommendations</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="form-card">
        <h3>Add Suggestion / Recommendation</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Suggestion Date *</label><input type="date" name="suggestion_date" required></div>
                <div class="form-group"><label>Reference Incident (if any)</label><input type="text" name="incident_ref" placeholder="e.g. INC/2024/01"></div>
                <div class="form-group"><label>Suggested By</label><input type="text" name="suggested_by"></div>
                <div class="form-group"><label>Priority</label>
                    <select name="priority"><option>High</option><option selected>Medium</option><option>Low</option></select>
                </div>
                <div class="form-group full"><label>Subject *</label><input type="text" name="subject" required placeholder="Brief subject of recommendation"></div>
                <div class="form-group full"><label>Description / Details</label><textarea name="description" rows="4" placeholder="Detailed suggestion or recommendation"></textarea></div>
            </div>
            <button type="submit" class="btn-primary">+ Submit Suggestion</button>
        </form>
    </div>
    <div class="table-card">
        <div class="table-header"><h3>All Suggestions (<?= count($records) ?>)</h3><div style="display:flex;gap:8px;"><a href="../export.php?table=suggestions" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div></div>
        <?php if (empty($records)): ?><p class="empty-msg">No suggestions recorded.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Subject</th><th>By</th><th>Priority</th><th>Status</th><th>Update Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i=>$r): ?>
            <tr>
                <td><?=$i+1?></td>
                <td><?= date('d M Y', strtotime($r['suggestion_date'])) ?></td>
                <td><?= htmlspecialchars($r['subject']) ?></td>
                <td><?= htmlspecialchars((isset($r['suggested_by']) ? $r['suggested_by'] : '-')) ?></td>
                <td><span class="badge <?= (isset($priorColors[$r['priority']]) ? $priorColors[$r['priority']] : 'badge-secondary') ?>"><?= $r['priority'] ?></span></td>
                <td><span class="badge <?= (isset($statusColors[$r['status']]) ? $statusColors[$r['status']] : 'badge-secondary') ?>"><?= $r['status'] ?></span></td>
                <td>
                    <select onchange="updateStatus(<?=$r['id']?>, this.value)" style="font-size:12px;padding:3px 6px;border-radius:4px;border:1px solid #ddd;">
                        <?php foreach(['Open','Under Review','Implemented','Rejected'] as $s): ?>
                        <option <?=$r['status']==$s?'selected':''?>><?=$s?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td style="white-space:nowrap;"><a href="edit.php?table=suggestions&id=<?=$r['id']?>&back=suggestions.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?=$r['id']?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script>
function updateStatus(id, status) {
    window.location.href = 'suggestions.php?status_update=' + id + '&new_status=' + encodeURIComponent(status);
}
</script>
<script src="../assets/js/main.js"></script>
</body></html>
