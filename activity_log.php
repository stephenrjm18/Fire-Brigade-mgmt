<?php
require_once 'db.php';
requireLogin();

// Clear all logs
if (isset($_GET['clear']) && $_GET['clear'] === 'all') {
    $pdo->exec("TRUNCATE TABLE activity_log");
    header('Location: activity_log.php?msg=cleared');
    exit();
}

$msg = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'cleared') $msg = 'Activity log cleared.';

// Filter
$where  = '1=1';
$params = [];
if (!empty($_GET['action']))  { $where .= ' AND action = ?';          $params[] = $_GET['action']; }
if (!empty($_GET['module']))  { $where .= ' AND module LIKE ?';        $params[] = '%'.$_GET['module'].'%'; }
if (!empty($_GET['date']))    { $where .= ' AND DATE(logged_at) = ?';  $params[] = $_GET['date']; }

// Paginate
$perPage = 50;
$page    = max(1, (int)((isset($_GET['page']) ? $_GET['page'] : 1)));
$offset  = ($page - 1) * $perPage;

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE $where");
$totalStmt->execute($params);
$total     = (int)$totalStmt->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT * FROM activity_log WHERE $where ORDER BY logged_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$actionColors = [
    'ADD'    => 'badge-success',
    'EDIT'   => 'badge-info',
    'DELETE' => 'badge-danger',
    'LOGIN'  => 'badge-warning',
    'LOGOUT' => 'badge-secondary',
    'EXPORT' => 'badge-secondary',
];

$modules = $pdo->query("SELECT DISTINCT module FROM activity_log ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Activity Log — Fire Brigade</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
</head>
<body>
<?php include 'assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header">
        <h1>📜 Activity Log</h1>
        <span class="date-badge"><?= date('d M Y') ?></span>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <!-- Filter Row -->
    <div class="filter-row">
        <div class="form-group">
            <label>Action</label>
            <select id="f_action">
                <option value="">All Actions</option>
                <?php foreach (['ADD','EDIT','DELETE','LOGIN','LOGOUT','EXPORT'] as $a): ?>
                <option value="<?= $a ?>" <?= ((isset($_GET['action']) ? $_GET['action'] : '')) === $a ? 'selected' : '' ?>><?= $a ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Module</label>
            <select id="f_module">
                <option value="">All Modules</option>
                <?php foreach ($modules as $m): ?>
                <option value="<?= htmlspecialchars($m) ?>" <?= ((isset($_GET['module']) ? $_GET['module'] : '')) === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Date</label>
            <input type="date" id="f_date" value="<?= htmlspecialchars((isset($_GET['date']) ? $_GET['date'] : '')) ?>">
        </div>
        <button class="btn-filter" onclick="applyFilter()">Apply</button>
        <button class="btn-filter" style="background:#e74c3c;" onclick="if(confirm('Clear all logs?')) window.location.href='activity_log.php?clear=all'">🗑 Clear All</button>
    </div>

    <!-- Stats bar -->
    <div class="stats-grid" style="margin-bottom:16px;">
        <?php
        $counts = $pdo->query("SELECT action, COUNT(*) as cnt FROM activity_log GROUP BY action")->fetchAll(PDO::FETCH_ASSOC);
        $cmap = []; foreach ($counts as $c) $cmap[$c['action']] = $c['cnt'];
        $statDef = ['ADD'=>['🟢','green'],'EDIT'=>['🔵','blue'],'DELETE'=>['🔴','red'],'LOGIN'=>['🟡','yellow'],'EXPORT'=>['🟣','purple']];
        foreach ($statDef as $act => [$ico, $col]):
        ?>
        <div class="stat-card <?= $col ?>">
            <div class="stat-icon"><?= $ico ?></div>
            <div class="stat-info">
                <span class="stat-num"><?= (isset($cmap[$act]) ? $cmap[$act] : 0) ?></span>
                <span class="stat-label"><?= $act ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="table-header">
            <h3>Log Entries (<?= $total ?> total)</h3>
            <div style="display:flex;gap:8px;">
                <button onclick="window.print()" class="btn-sm" style="background:#2980b9;font-size:11px;padding:5px 12px;border:none;cursor:pointer;">🖨 Print</button>
            </div>
        </div>
        <?php if (empty($logs)): ?>
            <p class="empty-msg">No activity recorded yet.</p>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date &amp; Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Record ID</th>
                    <th>Details</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $i => $log): ?>
            <tr>
                <td><?= $offset + $i + 1 ?></td>
                <td style="white-space:nowrap;"><?= date('d M Y H:i:s', strtotime($log['logged_at'])) ?></td>
                <td><?= htmlspecialchars($log['admin_user']) ?></td>
                <td><span class="badge <?= (isset($actionColors[$log['action']]) ? $actionColors[$log['action']] : 'badge-secondary') ?>"><?= $log['action'] ?></span></td>
                <td><?= htmlspecialchars($log['module']) ?></td>
                <td><?= (isset($log['record_id']) ? $log['record_id'] : '-') ?></td>
                <td><?= htmlspecialchars((isset($log['details']) ? $log['details'] : '-')) ?></td>
                <td><?= htmlspecialchars((isset($log['ip_address']) ? $log['ip_address'] : '-')) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div style="display:flex;gap:6px;padding:14px 0 4px;flex-wrap:wrap;">
            <?php for ($p = 1; $p <= $totalPages; $p++):
                $qp = http_build_query(array_merge($_GET, ['page' => $p]));
            ?>
            <a href="activity_log.php?<?= $qp ?>"
               style="padding:5px 12px;border-radius:4px;font-size:12px;font-weight:700;text-decoration:none;
                      background:<?= $p === $page ? '#c0392b' : '#f0f0f0' ?>;
                      color:<?= $p === $page ? '#fff' : '#444' ?>;">
                <?= $p ?>
            </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
<script src="assets/js/main.js"></script>
<script>
function applyFilter() {
    const a = document.getElementById('f_action').value;
    const m = document.getElementById('f_module').value;
    const d = document.getElementById('f_date').value;
    let url = 'activity_log.php?page=1';
    if (a) url += '&action=' + encodeURIComponent(a);
    if (m) url += '&module=' + encodeURIComponent(m);
    if (d) url += '&date=' + encodeURIComponent(d);
    window.location.href = url;
}
</script>
</body>
</html>
