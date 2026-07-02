<?php
require_once '../db.php';
requireLogin();
$msg = '';
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM mock_drills WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'mock_drills', $did, 'Record deleted');
    $msg='Record deleted successfully.'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO mock_drills (drill_date, drill_type, location, participants_count, duration_minutes, conducted_by, observations, outcome) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$_POST['drill_date'],$_POST['drill_type'],$_POST['location'],$_POST['participants_count'],$_POST['duration_minutes'],$_POST['conducted_by'],$_POST['observations'],$_POST['outcome']]);
    $msg = 'Mock drill record added.';
}
$where = '1=1'; $params = [];
if (!empty($_GET['month'])) { $where .= ' AND MONTH(drill_date)=?'; $params[] = $_GET['month']; }
if (!empty($_GET['year']))  { $where .= ' AND YEAR(drill_date)=?';  $params[] = $_GET['year']; }
$stmt = $pdo->prepare("SELECT * FROM mock_drills WHERE $where ORDER BY drill_date DESC");
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);
$outcomeColors = ['Satisfactory'=>'badge-success','Needs Improvement'=>'badge-warning','Unsatisfactory'=>'badge-danger'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Mock Drills — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header"><h1>🏋️ Mock Drill Records</h1><span class="date-badge"><?= date('d M Y') ?></span></div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="form-card">
        <h3>Add Mock Drill Record</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Drill Date *</label><input type="date" name="drill_date" required></div>
                <div class="form-group"><label>Drill Type</label><input type="text" name="drill_type" placeholder="e.g. Evacuation, Extinguisher Use"></div>
                <div class="form-group"><label>Location</label><input type="text" name="location" placeholder="Drill location"></div>
                <div class="form-group"><label>No. of Participants</label><input type="number" name="participants_count" min="0"></div>
                <div class="form-group"><label>Duration (minutes)</label><input type="number" name="duration_minutes" min="0"></div>
                <div class="form-group"><label>Conducted By</label><input type="text" name="conducted_by"></div>
                <div class="form-group"><label>Outcome</label>
                    <select name="outcome"><option>Satisfactory</option><option>Needs Improvement</option><option>Unsatisfactory</option></select>
                </div>
                <div class="form-group full"><label>Observations</label><textarea name="observations" placeholder="Details and observations during drill"></textarea></div>
            </div>
            <button type="submit" class="btn-primary">+ Add Drill Record</button>
        </form>
    </div>
    <div class="filter-row">
        <div class="form-group"><label>Month</label>
            <select id="f_month">
                <option value="">All</option>
                <?php for($m=1;$m<=12;$m++) echo "<option value='$m' ".(((isset($_GET['month']) ? $_GET['month'] : ''))==$m?'selected':'').">".date('F',mktime(0,0,0,$m,1))."</option>"; ?>
            </select>
        </div>
        <div class="form-group"><label>Year</label>
            <select id="f_year">
                <option value="">All</option>
                <?php for($y=date('Y');$y>=2020;$y--) echo "<option value='$y' ".(((isset($_GET['year']) ? $_GET['year'] : ''))==$y?'selected':'').">$y</option>"; ?>
            </select>
        </div>
        <button class="btn-filter" onclick="applyFilter()">Apply</button>
    </div>
    <div class="table-card">
        <div class="table-header"><h3>Drill Records (<?= count($records) ?>)</h3><div style="display:flex;gap:8px;"><a href="../export.php?table=mock_drills" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div></div>
        <?php if (empty($records)): ?><p class="empty-msg">No records.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Location</th><th>Participants</th><th>Duration</th><th>Conducted By</th><th>Outcome</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i=>$r): ?>
            <tr>
                <td><?=$i+1?></td>
                <td><?= date('d M Y', strtotime($r['drill_date'])) ?></td>
                <td><?= htmlspecialchars((isset($r['drill_type']) ? $r['drill_type'] : '-')) ?></td>
                <td><?= htmlspecialchars((isset($r['location']) ? $r['location'] : '-')) ?></td>
                <td><?= $r['participants_count'] ?></td>
                <td><?= $r['duration_minutes'] ? $r['duration_minutes'].' min' : '-' ?></td>
                <td><?= htmlspecialchars((isset($r['conducted_by']) ? $r['conducted_by'] : '-')) ?></td>
                <td><span class="badge <?= (isset($outcomeColors[$r['outcome']]) ? $outcomeColors[$r['outcome']] : 'badge-secondary') ?>"><?= $r['outcome'] ?></span></td>
                <td style="white-space:nowrap;"><a href="edit.php?table=mock_drills&id=<?=$r['id']?>&back=mock_drill.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?=$r['id']?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script>
function applyFilter() {
    const m = document.getElementById('f_month').value;
    const y = document.getElementById('f_year').value;
    let url = 'mock_drill.php?';
    if (m) url += 'month=' + m + '&';
    if (y) url += 'year=' + y;
    window.location.href = url;
}
</script>
<script src="../assets/js/main.js"></script>
</body></html>
