<?php
require_once 'db.php';
requireLogin();

// Stats
$incidents  = $pdo->query("SELECT COUNT(*) FROM fire_incidents")->fetchColumn();
$drills     = $pdo->query("SELECT COUNT(*) FROM mock_drills")->fetchColumn();
$trainings  = $pdo->query("SELECT COUNT(*) FROM training_records")->fetchColumn();
$equipment  = $pdo->query("SELECT COUNT(*) FROM equipment_availability")->fetchColumn();
$expiring   = $pdo->query("SELECT COUNT(*) FROM equipment_availability WHERE expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)")->fetchColumn();
$open_suggestions = $pdo->query("SELECT COUNT(*) FROM suggestions WHERE status='Open'")->fetchColumn();

// Incidents by month (current year)
$incByMonth = $pdo->query("SELECT MONTH(incident_date) as m, COUNT(*) as cnt FROM fire_incidents WHERE YEAR(incident_date)=YEAR(NOW()) GROUP BY m ORDER BY m")->fetchAll(PDO::FETCH_ASSOC);
$incData = array_fill(0, 12, 0);
foreach ($incByMonth as $r) $incData[$r['m']-1] = (int)$r['cnt'];

// Drills by month
$drillByMonth = $pdo->query("SELECT MONTH(drill_date) as m, COUNT(*) as cnt FROM mock_drills WHERE YEAR(drill_date)=YEAR(NOW()) GROUP BY m ORDER BY m")->fetchAll(PDO::FETCH_ASSOC);
$drillData = array_fill(0, 12, 0);
foreach ($drillByMonth as $r) $drillData[$r['m']-1] = (int)$r['cnt'];

// Equipment by type
$eqTypes = $pdo->query("SELECT equipment_type, SUM(quantity) as total FROM equipment_availability GROUP BY equipment_type")->fetchAll(PDO::FETCH_ASSOC);
$eqLabels = array_column($eqTypes, 'equipment_type');
$eqCounts = array_column($eqTypes, 'total');

// Recent incidents
$recentInc = $pdo->query("SELECT * FROM fire_incidents ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Fire Brigade Management System</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
<script src="chart.umd.js"></script> 
</head>
<body>

<?php include 'assets/nav.php'; ?>

<div class="main-content">
    <div class="page-header">
        <h1>Dashboard Overview</h1>
        <span class="date-badge"><?= date('d M Y, D') ?></span>
    </div>

    <!-- Stat Cards -->
    <div class="stats-grid">
        <div class="stat-card red">
            <div class="stat-icon">🔥</div>
            <div class="stat-info">
                <span class="stat-num"><?= $incidents ?></span>
                <span class="stat-label">Fire Incidents</span>
            </div>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon">🧯</div>
            <div class="stat-info">
                <span class="stat-num"><?= $equipment ?></span>
                <span class="stat-label">Equipment Entries</span>
            </div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-icon">⚠️</div>
            <div class="stat-info">
                <span class="stat-num"><?= $expiring ?></span>
                <span class="stat-label">Expiring Soon (30d)</span>
            </div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon">🏋️</div>
            <div class="stat-info">
                <span class="stat-num"><?= $drills ?></span>
                <span class="stat-label">Mock Drills</span>
            </div>
        </div>
        <div class="stat-card green">
            <div class="stat-icon">🎓</div>
            <div class="stat-info">
                <span class="stat-num"><?= $trainings ?></span>
                <span class="stat-label">Training Records</span>
            </div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon">💡</div>
            <div class="stat-info">
                <span class="stat-num"><?= $open_suggestions ?></span>
                <span class="stat-label">Open Suggestions</span>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-row">
        <div class="chart-card">
            <h3>Fire Incidents — <?= date('Y') ?></h3>
            <canvas id="incidentChart" height="120"></canvas>
        </div>
        <div class="chart-card">
            <h3>Mock Drills — <?= date('Y') ?></h3>
            <canvas id="drillChart" height="120"></canvas>
        </div>
        <div class="chart-card small">
            <h3>Equipment by Type</h3>
            <canvas id="eqChart" height="140"></canvas>
        </div>
    </div>

    <!-- Recent Incidents Table -->
    <div class="table-card">
        <div class="table-header">
            <h3>Recent Fire Incidents</h3>
            <a href="partA/fire_incidents.php" class="btn-sm">View All →</a>
        </div>
        <?php if (empty($recentInc)): ?>
            <p class="empty-msg">No incidents recorded yet.</p>
        <?php else: ?>
        <table class="data-table">
            <thead><tr><th>#</th><th>Date</th><th>Location</th><th>Cause</th><th>Reported By</th></tr></thead>
            <tbody>
            <?php foreach ($recentInc as $i => $inc): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d M Y', strtotime($inc['incident_date'])) ?></td>
                    <td><?= htmlspecialchars($inc['location']) ?></td>
                    <td><?= htmlspecialchars((isset($inc['cause']) ? $inc['cause'] : '-')) ?></td>
                    <td><?= htmlspecialchars((isset($inc['reported_by']) ? $inc['reported_by'] : '-')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<script>
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const incData  = <?= json_encode($incData) ?>;
const drillData = <?= json_encode($drillData) ?>;
const eqLabels = <?= json_encode($eqLabels) ?>;
const eqCounts = <?= json_encode(array_map('intval', $eqCounts)) ?>;

new Chart(document.getElementById('incidentChart'), {
    type: 'bar',
    data: { labels: months, datasets: [{ label: 'Incidents', data: incData, backgroundColor: '#e74c3c88', borderColor: '#e74c3c', borderWidth: 2, borderRadius: 4 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
new Chart(document.getElementById('drillChart'), {
    type: 'line',
    data: { labels: months, datasets: [{ label: 'Drills', data: drillData, borderColor: '#e67e22', backgroundColor: '#e67e2222', borderWidth: 2, tension: 0.4, fill: true, pointBackgroundColor: '#e67e22' }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
if (eqLabels.length > 0) {
    new Chart(document.getElementById('eqChart'), {
        type: 'doughnut',
        data: { labels: eqLabels, datasets: [{ data: eqCounts, backgroundColor: ['#e74c3c','#e67e22','#f39c12','#27ae60','#2980b9','#8e44ad'], borderWidth: 2 }] },
        options: { plugins: { legend: { position: 'bottom', labels: { font: { size: 10 } } } } }
    });
}
</script>
<script src="assets/js/main.js"></script>
</body>
</html>
