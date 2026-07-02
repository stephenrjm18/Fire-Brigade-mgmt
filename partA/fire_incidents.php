<?php
require_once '../db.php';
requireLogin();
$msg = '';

// Delete
if (isset($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM fire_incidents WHERE id=?")->execute([$did]);
    logActivity($pdo, 'DELETE', 'fire_incidents', $did, 'Record deleted');
    $msg = 'Record deleted successfully.';
}

// Add
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("INSERT INTO fire_incidents (incident_date, location, description, cause, damage_details, action_taken, reported_by) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$_POST['incident_date'], $_POST['location'], $_POST['description'], $_POST['cause'], $_POST['damage_details'], $_POST['action_taken'], $_POST['reported_by']]);
    logActivity($pdo, 'ADD', 'fire_incidents', (int)$pdo->lastInsertId(), 'New incident added');
    $msg = 'Fire incident record added successfully.';
}

// Filter
$where = '1=1';
$params = [];
if (!empty($_GET['month'])) { $where .= ' AND MONTH(incident_date)=?'; $params[] = $_GET['month']; }
if (!empty($_GET['year']))  { $where .= ' AND YEAR(incident_date)=?';  $params[] = $_GET['year'];  }
$records = $pdo->prepare("SELECT * FROM fire_incidents WHERE $where ORDER BY incident_date DESC");
$records->execute($params);
$records = $records->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Fire Incidents — Fire Brigade Management System</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">

</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header">
        <h1>🔥 Fire Incident Reports</h1>
        <span class="date-badge"><?= date('d M Y') ?></span>
    </div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="form-card">
        <h3>Add New Fire Incident</h3>
        <form method="POST">
            <div class="form-grid">
                <div class="form-group"><label>Incident Date *</label><input type="date" name="incident_date" required></div>
                <div class="form-group"><label>Location *</label><input type="text" name="location" placeholder="Location of incident" required></div>
                <div class="form-group"><label>Cause</label><input type="text" name="cause" placeholder="Cause of fire"></div>
                <div class="form-group"><label>Reported By</label><input type="text" name="reported_by" placeholder="Name of reporter"></div>
                <div class="form-group full"><label>Description</label><textarea name="description" placeholder="Brief description of incident"></textarea></div>
                <div class="form-group"><label>Damage Details</label><textarea name="damage_details" placeholder="Property/equipment damage"></textarea></div>
                <div class="form-group"><label>Action Taken</label><textarea name="action_taken" placeholder="Response and action taken"></textarea></div>
            </div>
            <button type="submit" class="btn-primary">+ Add Incident Record</button>
        </form>
    </div>

    <div class="filter-row">
        <div class="form-group"><label>Filter by Month</label>
            <select name="month" id="f_month">
                <option value="">All Months</option>
                <?php for($m=1;$m<=12;$m++) echo "<option value='$m' " . (((isset($_GET['month']) ? $_GET['month'] : '')) == $m ? 'selected' : '') . ">" . date('F', mktime(0,0,0,$m,1)) . "</option>"; ?>
            </select>
        </div>
        <div class="form-group"><label>Filter by Year</label>
            <select name="year" id="f_year">
                <option value="">All Years</option>
                <?php for($y=date('Y');$y>=2020;$y--) echo "<option value='$y' ".(((isset($_GET['year']) ? $_GET['year'] : ''))==$y?'selected':'').">$y</option>"; ?>
            </select>
        </div>
        <button class="btn-filter" onclick="applyFilter()">Apply Filter</button>
    </div>

    <div class="table-card">
        <div class="table-header">
            <h3>All Incidents (<?= count($records) ?> records)</h3>
        <div style="display:flex;gap:8px;"><a href="../export.php?table=fire_incidents" class="btn-sm" style="background:#27ae60;font-size:11px;padding:5px 12px;">&#11015; Export CSV</a><button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">&#128438; Print</button></div>
        </div>
        <?php if (empty($records)): ?>
            <p class="empty-msg">No incidents recorded yet.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Location</th><th>Cause</th><th>Description</th><th>Action Taken</th><th>Reported By</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($records as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= date('d M Y', strtotime($r['incident_date'])) ?></td>
                <td><?= htmlspecialchars($r['location']) ?></td>
                <td><?= htmlspecialchars((isset($r['cause']) ? $r['cause'] : '-')) ?></td>
                <td><?= htmlspecialchars(substr((isset($r['description']) ? $r['description'] : '-'), 0, 60)) ?>...</td>
                <td><?= htmlspecialchars(substr((isset($r['action_taken']) ? $r['action_taken'] : '-'), 0, 60)) ?>...</td>
                <td><?= htmlspecialchars((isset($r['reported_by']) ? $r['reported_by'] : '-')) ?></td>
                <td style="white-space:nowrap;"><a href="edit.php?table=fire_incidents&id=<?= $r['id'] ?>&back=fire_incidents.php" class="btn-sm" style="font-size:11px;padding:4px 9px;margin-right:4px;">&#9998; Edit</a><a href="?delete=<?= $r['id'] ?>" class="btn-delete" onclick="return confirm('Delete this record?')">Delete</a></td>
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
    let url = 'fire_incidents.php?';
    if (m) url += 'month=' + m + '&';
    if (y) url += 'year=' + y;
    window.location.href = url;
}
</script>
<script src="../assets/js/main.js"></script>
</body></html>
