<?php
require_once 'db.php';
requireLogin();

$q       = trim((isset($_GET['q']) ? $_GET['q'] : ''));
$results = [];

if ($q !== '' && strlen($q) >= 2) {
    $like = "%$q%";

    // Fire Incidents
    $r = $pdo->prepare("SELECT id, incident_date as date, location as title, cause as subtitle, 'Fire Incident' as module, 'fire_incidents.php' as link FROM fire_incidents WHERE location LIKE ? OR cause LIKE ? OR description LIKE ? OR reported_by LIKE ? LIMIT 10");
    $r->execute([$like,$like,$like,$like]);
    $results['Fire Incidents'] = $r->fetchAll(PDO::FETCH_ASSOC);

    // Inspection Schedule
    $r = $pdo->prepare("SELECT id, inspection_date as date, area_inspected as title, inspected_by as subtitle, 'Inspection Schedule' as module, 'inspection_schedule.php' as link FROM inspection_schedule WHERE area_inspected LIKE ? OR inspected_by LIKE ? OR remarks LIKE ? LIMIT 10");
    $r->execute([$like,$like,$like]);
    $results['Inspection Schedule'] = $r->fetchAll(PDO::FETCH_ASSOC);

    // Firemen Deployment
    $r = $pdo->prepare("SELECT id, deployment_date as date, fireman_name as title, rank as subtitle, 'Firemen Deployment' as module, 'firemen_deployment.php' as link FROM firemen_deployment WHERE fireman_name LIKE ? OR rank LIKE ? OR post_location LIKE ? LIMIT 10");
    $r->execute([$like,$like,$like]);
    $results['Firemen Deployment'] = $r->fetchAll(PDO::FETCH_ASSOC);

    // Equipment
    $r = $pdo->prepare("SELECT id, expiry_date as date, equipment_type as title, location as subtitle, 'Equipment Availability' as module, 'equipment_availability.php' as link FROM equipment_availability WHERE equipment_type LIKE ? OR location LIKE ? LIMIT 10");
    $r->execute([$like,$like]);
    $results['Equipment Availability'] = $r->fetchAll(PDO::FETCH_ASSOC);

    // Training Records
    $r = $pdo->prepare("SELECT id, training_date as date, employee_name as title, department as subtitle, 'Training Records' as module, 'training_records.php' as link FROM training_records WHERE employee_name LIKE ? OR department LIKE ? OR employee_id LIKE ? OR trainer_name LIKE ? LIMIT 10");
    $r->execute([$like,$like,$like,$like]);
    $results['Training Records'] = $r->fetchAll(PDO::FETCH_ASSOC);

    // Mock Drills
    $r = $pdo->prepare("SELECT id, drill_date as date, drill_type as title, location as subtitle, 'Mock Drills' as module, 'mock_drill.php' as link FROM mock_drills WHERE drill_type LIKE ? OR location LIKE ? OR conducted_by LIKE ? LIMIT 10");
    $r->execute([$like,$like,$like]);
    $results['Mock Drills'] = $r->fetchAll(PDO::FETCH_ASSOC);

    // Suggestions
    $r = $pdo->prepare("SELECT id, suggestion_date as date, subject as title, suggested_by as subtitle, 'Suggestions' as module, 'suggestions.php' as link FROM suggestions WHERE subject LIKE ? OR suggested_by LIKE ? OR description LIKE ? LIMIT 10");
    $r->execute([$like,$like,$like]);
    $results['Suggestions'] = $r->fetchAll(PDO::FETCH_ASSOC);

    $results = array_filter($results, function($v) { return !empty($v); });
}

$totalFound = array_sum(array_map('count', $results));

function highlight($text, $q) {
    if (!$q) return htmlspecialchars($text);
    return preg_replace('/(' . preg_quote(htmlspecialchars($q), '/') . ')/i', '<mark style="background:#ffe082;padding:0 2px;border-radius:2px;">$1</mark>', htmlspecialchars((isset($text) ? $text : '')));
}

$moduleIcons = [
    'Fire Incidents'         => '🔥',
    'Inspection Schedule'    => '📋',
    'Firemen Deployment'     => '👷',
    'Equipment Availability' => '🧯',
    'Training Records'       => '🎓',
    'Mock Drills'            => '🏋️',
    'Suggestions'            => '💡',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Search — Fire Brigade</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
<!-- <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;600;700&family=Source+Sans+3:wght@300;400;600&display=swap" rel="stylesheet"> -->
</head>
<body>
<?php include 'assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header">
        <h1>🔍 Global Search</h1>
        <span class="date-badge"><?= date('d M Y') ?></span>
    </div>

    <!-- Search Bar -->
    <div class="form-card" style="padding:18px 20px;">
        <form method="GET" action="search.php" style="display:flex;gap:10px;align-items:flex-end;">
            <div class="form-group" style="flex:1;margin:0;">
                <label>Search across all modules</label>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>"
                       placeholder="Enter name, location, date, type, keyword..."
                       style="font-size:15px;padding:10px 14px;"
                       autofocus>
            </div>
            <button type="submit" class="btn-primary" style="margin-top:0;height:40px;padding:0 24px;">Search</button>
            <?php if ($q): ?>
            <a href="search.php" class="btn-sm" style="height:40px;display:flex;align-items:center;background:#999;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($q !== '' && strlen($q) < 2): ?>
        <div class="alert alert-danger">Please enter at least 2 characters to search.</div>
    <?php elseif ($q !== ''): ?>

        <div style="margin-bottom:16px;font-size:14px;color:#666;">
            Found <strong><?= $totalFound ?></strong> result(s) for "<strong><?= htmlspecialchars($q) ?></strong>" across <?= count($results) ?> module(s).
        </div>

        <?php if (empty($results)): ?>
            <div class="table-card"><p class="empty-msg">No records found matching "<?= htmlspecialchars($q) ?>".</p></div>
        <?php else: ?>
            <?php foreach ($results as $moduleName => $rows): ?>
            <div class="table-card" style="margin-bottom:16px;">
                <div class="table-header">
                    <h3><?= ((isset($moduleIcons[$moduleName]) ? $moduleIcons[$moduleName] : '📄')) . ' ' . htmlspecialchars($moduleName) ?>
                        <span style="font-size:12px;color:#999;font-family:sans-serif;font-weight:400;margin-left:6px;">(<?= count($rows) ?> match<?= count($rows) !== 1 ? 'es' : '' ?>)</span>
                    </h3>
                    <a href="partA/<?= $rows[0]['link'] ?>" class="btn-sm">Open Module →</a>
                </div>
                <table class="data-table">
                    <thead><tr><th>#</th><th>Date</th><th>Title / Name</th><th>Details</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $i => $row): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td style="white-space:nowrap;"><?= $row['date'] ? date('d M Y', strtotime($row['date'])) : '-' ?></td>
                        <td><?= highlight($row['title'], $q) ?></td>
                        <td><?= highlight((isset($row['subtitle']) ? $row['subtitle'] : ''), $q) ?></td>
                        <td>
                            <a href="partA/edit.php?table=<?= urlencode(strtolower(str_replace(' ', '_', $moduleName))) ?>&id=<?= $row['id'] ?>&back=<?= urlencode('../partA/' . $row['link']) ?>"
                               class="btn-sm" style="font-size:11px;padding:4px 9px;">✏ Edit</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php else: ?>
        <!-- Search Tips when idle -->
        <div class="table-card">
            <div style="padding:24px;text-align:center;">
                <div style="font-size:52px;margin-bottom:12px;">🔍</div>
                <h3 style="font-family:'Oswald',sans-serif;color:#c0392b;margin-bottom:8px;">Search All Records</h3>
                <p style="color:#888;font-size:14px;max-width:420px;margin:0 auto 20px;">
                    Search simultaneously across Fire Incidents, Inspections, Deployments, Equipment, Training, Drills and Suggestions.
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;font-size:12px;">
                    <?php foreach (['fireman name','location','department','equipment type','drill type','suggested by'] as $tip): ?>
                    <span onclick="document.querySelector('input[name=q]').value='<?= $tip ?>'" style="background:#f0f0f0;padding:5px 12px;border-radius:20px;cursor:pointer;color:#555;" title="Click to try">
                        Try: "<?= $tip ?>"
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
