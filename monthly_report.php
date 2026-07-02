<?php
require_once 'db.php';
requireLogin();

$selMonth = (int)(isset($_GET['month']) ? $_GET['month'] : date('n'));
$selYear  = (int)(isset($_GET['year'])  ? $_GET['year']  : date('Y'));

$m = str_pad($selMonth, 2, '0', STR_PAD_LEFT);
$y = $selYear;

// ── Fetch report data ──────────────────────────────────────
$incidents = $pdo->prepare("SELECT * FROM fire_incidents WHERE MONTH(incident_date)=? AND YEAR(incident_date)=? ORDER BY incident_date");
$incidents->execute([$selMonth,$y]); $incidents = $incidents->fetchAll(PDO::FETCH_ASSOC);

$inspections = $pdo->prepare("SELECT * FROM inspection_schedule WHERE MONTH(inspection_date)=? AND YEAR(inspection_date)=? ORDER BY inspection_date");
$inspections->execute([$selMonth,$y]); $inspections = $inspections->fetchAll(PDO::FETCH_ASSOC);

$drills = $pdo->prepare("SELECT * FROM mock_drills WHERE MONTH(drill_date)=? AND YEAR(drill_date)=? ORDER BY drill_date");
$drills->execute([$selMonth,$y]); $drills = $drills->fetchAll(PDO::FETCH_ASSOC);

$trainings = $pdo->prepare("SELECT * FROM training_records WHERE MONTH(training_date)=? AND YEAR(training_date)=? ORDER BY training_date");
$trainings->execute([$selMonth,$y]); $trainings = $trainings->fetchAll(PDO::FETCH_ASSOC);

$suggestions = $pdo->prepare("SELECT * FROM suggestions WHERE MONTH(suggestion_date)=? AND YEAR(suggestion_date)=? ORDER BY suggestion_date");
$suggestions->execute([$selMonth,$y]); $suggestions = $suggestions->fetchAll(PDO::FETCH_ASSOC);

$deployments = $pdo->prepare("SELECT COUNT(DISTINCT fireman_name) as cnt FROM firemen_deployment WHERE MONTH(deployment_date)=? AND YEAR(deployment_date)=?");
$deployments->execute([$selMonth,$y]); $deployCount = $deployments->fetchColumn();

// Drill outcomes for chart
$drillOutcomes = ['Satisfactory'=>0,'Needs Improvement'=>0,'Unsatisfactory'=>0];
foreach ($drills as $d) $drillOutcomes[$d['outcome']] = ((isset($drillOutcomes[$d['outcome']]) ? $drillOutcomes[$d['outcome']] : 0)) + 1;

// Inspection statuses for chart
$inspStatus = ['Completed'=>0,'Pending'=>0,'Scheduled'=>0];
foreach ($inspections as $insp) $inspStatus[$insp['status']] = ((isset($inspStatus[$insp['status']]) ? $inspStatus[$insp['status']] : 0)) + 1;

$monthName = date('F', mktime(0,0,0,$selMonth,1));
$reportTitle = "Fire Brigade Monthly Report — $monthName $y";

// Log report generation
logActivity($pdo, 'EXPORT', 'monthly_report', null, "Generated report for $monthName $y");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Monthly Report — Fire Brigade</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
<script src="chart.umd.js"></script> 
<style>
#report-body .chart-card canvas { max-height: 230px; }
@media print {
    .no-print { display:none !important; }
    .charts-row { display:grid !important; }
    .chart-card canvas { max-height:160px; }
    .report-header { background:#c0392b !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
}
</style>
</head>
<body>
<?php include 'assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header no-print">
        <h1>📊 Monthly Report Generator</h1>
        <span class="date-badge"><?= date('d M Y') ?></span>
    </div>

    <!-- Period Selector -->
    <div class="filter-row no-print" style="margin-bottom:20px;">
        <div class="form-group">
            <label>Month</label>
            <select id="sel_month">
                <?php for ($mo = 1; $mo <= 12; $mo++): ?>
                <option value="<?= $mo ?>" <?= $mo === $selMonth ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$mo,1)) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Year</label>
            <select id="sel_year">
                <?php for ($yr = date('Y'); $yr >= 2020; $yr--): ?>
                <option value="<?= $yr ?>" <?= $yr === $y ? 'selected' : '' ?>><?= $yr ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button class="btn-filter" onclick="loadReport()">Generate Report</button>
        <button class="btn-filter" style="background:#2980b9;" onclick="window.print()">🖨 Print Report</button>
    </div>

    <!-- Report Content -->
    <div id="report-body">

        <!-- Report Header (visible in print) -->
        <div class="report-header" style="background:#c0392b;color:white;padding:20px 24px;border-radius:10px 10px 0 0;margin-bottom:0;">
            <div style="display:flex;align-items:center;gap:16px;">
                <span style="font-size:44px;">🔥</span>
                <div>
                    <h2 style="font-family:'Oswald',sans-serif;font-size:22px;letter-spacing:1px;"><?= $reportTitle ?></h2>
                    <p style="opacity:0.85;font-size:13px;margin-top:3px;">HVF Fire Brigade Section &nbsp;|&nbsp; Digital Management System &nbsp;|&nbsp; Generated: <?= date('d M Y H:i') ?></p>
                </div>
            </div>
        </div>

        <!-- Summary Stats -->
        <div style="background:white;border:1px solid #eee;border-top:none;padding:20px;margin-bottom:20px;border-radius:0 0 10px 10px;">
            <h3 style="font-family:'Oswald',sans-serif;font-size:16px;color:#555;margin-bottom:14px;text-transform:uppercase;letter-spacing:0.5px;">Executive Summary</h3>
            <div class="stats-grid">
                <div class="stat-card red"><div class="stat-icon">🔥</div><div class="stat-info"><span class="stat-num"><?= count($incidents) ?></span><span class="stat-label">Incidents</span></div></div>
                <div class="stat-card blue"><div class="stat-icon">📋</div><div class="stat-info"><span class="stat-num"><?= count($inspections) ?></span><span class="stat-label">Inspections</span></div></div>
                <div class="stat-card orange"><div class="stat-icon">🏋️</div><div class="stat-info"><span class="stat-num"><?= count($drills) ?></span><span class="stat-label">Mock Drills</span></div></div>
                <div class="stat-card green"><div class="stat-icon">🎓</div><div class="stat-info"><span class="stat-num"><?= count($trainings) ?></span><span class="stat-label">Trainings</span></div></div>
                <div class="stat-card purple"><div class="stat-icon">💡</div><div class="stat-info"><span class="stat-num"><?= count($suggestions) ?></span><span class="stat-label">Suggestions</span></div></div>
                <div class="stat-card yellow"><div class="stat-icon">👷</div><div class="stat-info"><span class="stat-num"><?= $deployCount ?></span><span class="stat-label">Firemen Deployed</span></div></div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-row" style="margin-bottom:20px;">
            <div class="chart-card">
                <h3>Drill Outcomes</h3>
                <canvas id="drillChart" height="120"></canvas>
            </div>
            <div class="chart-card">
                <h3>Inspection Status</h3>
                <canvas id="inspChart" height="120"></canvas>
            </div>
            <div class="chart-card small">
                <h3>Suggestion Priority</h3>
                <canvas id="suggChart" height="140"></canvas>
            </div>
        </div>

        <!-- Fire Incidents Table -->
        <?php if (!empty($incidents)): ?>
        <div class="table-card" style="margin-bottom:16px;">
            <div class="table-header"><h3>🔥 Fire Incidents (<?= count($incidents) ?>)</h3></div>
            <table class="data-table">
                <thead><tr><th>#</th><th>Date</th><th>Location</th><th>Cause</th><th>Action Taken</th><th>Reported By</th></tr></thead>
                <tbody>
                <?php foreach ($incidents as $i => $r): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d M Y', strtotime($r['incident_date'])) ?></td>
                    <td><?= htmlspecialchars($r['location']) ?></td>
                    <td><?= htmlspecialchars((isset($r['cause']) ? $r['cause'] : '-')) ?></td>
                    <td><?= htmlspecialchars(substr((isset($r['action_taken']) ? $r['action_taken'] : '-'), 0, 80)) ?>...</td>
                    <td><?= htmlspecialchars((isset($r['reported_by']) ? $r['reported_by'] : '-')) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Mock Drills Table -->
        <?php if (!empty($drills)): ?>
        <div class="table-card" style="margin-bottom:16px;">
            <div class="table-header"><h3>🏋️ Mock Drills Conducted (<?= count($drills) ?>)</h3></div>
            <table class="data-table">
                <thead><tr><th>#</th><th>Date</th><th>Type</th><th>Location</th><th>Participants</th><th>Duration</th><th>Outcome</th></tr></thead>
                <tbody>
                <?php
                $outColors = ['Satisfactory'=>'badge-success','Needs Improvement'=>'badge-warning','Unsatisfactory'=>'badge-danger'];
                foreach ($drills as $i => $r): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d M Y', strtotime($r['drill_date'])) ?></td>
                    <td><?= htmlspecialchars((isset($r['drill_type']) ? $r['drill_type'] : '-')) ?></td>
                    <td><?= htmlspecialchars((isset($r['location']) ? $r['location'] : '-')) ?></td>
                    <td><?= $r['participants_count'] ?></td>
                    <td><?= $r['duration_minutes'] ? $r['duration_minutes'].' min' : '-' ?></td>
                    <td><span class="badge <?= (isset($outColors[$r['outcome']]) ? $outColors[$r['outcome']] : 'badge-secondary') ?>"><?= $r['outcome'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Trainings Table -->
        <?php if (!empty($trainings)): ?>
        <div class="table-card" style="margin-bottom:16px;">
            <div class="table-header"><h3>🎓 Training Conducted (<?= count($trainings) ?>)</h3></div>
            <table class="data-table">
                <thead><tr><th>#</th><th>Date</th><th>Employee</th><th>Department</th><th>Training Type</th><th>Trainer</th></tr></thead>
                <tbody>
                <?php foreach ($trainings as $i => $r): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d M Y', strtotime($r['training_date'])) ?></td>
                    <td><?= htmlspecialchars($r['employee_name']) ?></td>
                    <td><?= htmlspecialchars((isset($r['department']) ? $r['department'] : '-')) ?></td>
                    <td><?= htmlspecialchars((isset($r['training_type']) ? $r['training_type'] : '-')) ?></td>
                    <td><?= htmlspecialchars((isset($r['trainer_name']) ? $r['trainer_name'] : '-')) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Inspections Table -->
        <?php if (!empty($inspections)): ?>
        <div class="table-card" style="margin-bottom:16px;">
            <div class="table-header"><h3>📋 Inspections (<?= count($inspections) ?>)</h3></div>
            <table class="data-table">
                <thead><tr><th>#</th><th>Date</th><th>Area</th><th>Inspected By</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php
                $stColors = ['Completed'=>'badge-success','Pending'=>'badge-warning','Scheduled'=>'badge-info'];
                foreach ($inspections as $i => $r): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d M Y', strtotime($r['inspection_date'])) ?></td>
                    <td><?= htmlspecialchars($r['area_inspected']) ?></td>
                    <td><?= htmlspecialchars((isset($r['inspected_by']) ? $r['inspected_by'] : '-')) ?></td>
                    <td><span class="badge <?= (isset($stColors[$r['status']]) ? $stColors[$r['status']] : 'badge-secondary') ?>"><?= $r['status'] ?></span></td>
                    <td><?= htmlspecialchars(substr((isset($r['remarks']) ? $r['remarks'] : '-'), 0, 60)) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Suggestions Table -->
        <?php if (!empty($suggestions)): ?>
        <div class="table-card" style="margin-bottom:16px;">
            <div class="table-header"><h3>💡 Suggestions &amp; Recommendations (<?= count($suggestions) ?>)</h3></div>
            <table class="data-table">
                <thead><tr><th>#</th><th>Date</th><th>Subject</th><th>By</th><th>Priority</th><th>Status</th></tr></thead>
                <tbody>
                <?php
                $prColors = ['High'=>'badge-danger','Medium'=>'badge-warning','Low'=>'badge-info'];
                $stColors2= ['Open'=>'badge-danger','Under Review'=>'badge-warning','Implemented'=>'badge-success','Rejected'=>'badge-secondary'];
                foreach ($suggestions as $i => $r): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d M Y', strtotime($r['suggestion_date'])) ?></td>
                    <td><?= htmlspecialchars($r['subject']) ?></td>
                    <td><?= htmlspecialchars((isset($r['suggested_by']) ? $r['suggested_by'] : '-')) ?></td>
                    <td><span class="badge <?= (isset($prColors[$r['priority']]) ? $prColors[$r['priority']] : 'badge-secondary') ?>"><?= $r['priority'] ?></span></td>
                    <td><span class="badge <?= (isset($stColors2[$r['status']]) ? $stColors2[$r['status']] : 'badge-secondary') ?>"><?= $r['status'] ?></span></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (empty($incidents) && empty($drills) && empty($trainings) && empty($inspections) && empty($suggestions)): ?>
        <div class="table-card"><p class="empty-msg">No records found for <?= $monthName ?> <?= $y ?>.</p></div>
        <?php endif; ?>

        <!-- Report Footer -->
        <div style="background:#f8f9fa;border:1px solid #eee;border-radius:8px;padding:14px 18px;font-size:12px;color:#999;text-align:center;margin-top:10px;">
            End of Report — <?= $reportTitle ?> &nbsp;|&nbsp; Prepared by: <?= htmlspecialchars((isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin')) ?> &nbsp;|&nbsp; <?= date('d M Y H:i') ?>
        </div>

    </div><!-- end report-body -->
</div>

<script src="assets/js/main.js"></script>
<script>
function loadReport() {
    const m = document.getElementById('sel_month').value;
    const y = document.getElementById('sel_year').value;
    window.location.href = 'monthly_report.php?month=' + m + '&year=' + y;
}

const drillData   = <?= json_encode(array_values($drillOutcomes)) ?>;
const drillLabels = <?= json_encode(array_keys($drillOutcomes)) ?>;
const inspData    = <?= json_encode(array_values($inspStatus)) ?>;
const inspLabels  = <?= json_encode(array_keys($inspStatus)) ?>;

const suggPriority = {High:0, Medium:0, Low:0};
<?php foreach ($suggestions as $s): ?>
suggPriority['<?= $s['priority'] ?>']++;
<?php endforeach; ?>

if (document.getElementById('drillChart')) {
    new Chart(document.getElementById('drillChart'), {
        type: 'pie',
        data: { labels: drillLabels, datasets: [{ data: drillData, backgroundColor: ['#27ae60','#f39c12','#e74c3c'], borderWidth:2 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
    });
}
if (document.getElementById('inspChart')) {
    new Chart(document.getElementById('inspChart'), {
        type: 'doughnut',
        data: { labels: inspLabels, datasets: [{ data: inspData, backgroundColor: ['#27ae60','#f39c12','#2980b9'], borderWidth:2 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } } }
    });
}
if (document.getElementById('suggChart')) {
    new Chart(document.getElementById('suggChart'), {
        type: 'bar',
        data: {
            labels: ['High','Medium','Low'],
            datasets: [{ data: [suggPriority.High, suggPriority.Medium, suggPriority.Low],
                backgroundColor: ['#e74c3c','#f39c12','#2980b9'], borderRadius:4 }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
}
</script>
</body>
</html>