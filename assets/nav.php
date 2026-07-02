<?php


$_navUnread   = 0;
$_navExpiring = 0;
try {
    // Only count non-dismissed unread notifications for the badge
    $_navUnread   = (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read=0 AND dismissed=0")->fetchColumn();
    $_navExpiring = (int)$pdo->query("SELECT COUNT(*) FROM equipment_availability WHERE expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)")->fetchColumn();
} catch (Exception $e) {}

$_depth = substr_count(str_replace($_SERVER['DOCUMENT_ROOT'], '', $_SERVER['SCRIPT_FILENAME']), DIRECTORY_SEPARATOR) - 1;
$_pfx   = ($_depth <= 1) ? '' : '../';

// API path for badge polling — relative to document root
$_apiPath = $_pfx . 'api/notifications.php?action=count';
?>
<nav class="sidebar">
    <div class="sidebar-brand">
        <span class="brand-fire">🔥</span>
        <div>
            <strong>Fire Brigade</strong>
            <small>Management System</small>
        </div>
    </div>

    <div class="nav-section-label">Main</div>
    <a href="<?= BASE_URL ?>dashboard.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>">
        <span>📊</span> Dashboard
    </a>
    <a href="<?= BASE_URL ?>search.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='search.php'?'active':'' ?>">
        <span>🔍</span> Global Search
    </a>
    <a href="<?= BASE_URL ?>notifications.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='notifications.php'?'active':'' ?>">
        <span>🔔</span> Notifications
        <span data-notif-badge
              style="margin-left:auto;background:#e74c3c;color:white;font-size:10px;font-weight:700;
                     padding:2px 6px;border-radius:10px;line-height:1.4;
                     <?= $_navUnread === 0 ? 'display:none;' : '' ?>">
            <?= $_navUnread ?>
        </span>
    </a>
    <a href="<?= BASE_URL ?>monthly_report.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='monthly_report.php'?'active':'' ?>">
        <span>📊</span> Monthly Report
    </a>

    <div class="nav-section-label">Part A — Live Records</div>
    <a href="<?= BASE_URL ?>partA/fire_incidents.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='fire_incidents.php'?'active':'' ?>">
        <span>🔥</span> Fire Incidents
    </a>
    <a href="<?= BASE_URL ?>partA/inspection_schedule.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='inspection_schedule.php'?'active':'' ?>">
        <span>📋</span> Inspection Schedule
    </a>
    <a href="<?= BASE_URL ?>partA/firemen_deployment.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='firemen_deployment.php'?'active':'' ?>">
        <span>👷</span> Firemen Deployment
    </a>
    <a href="<?= BASE_URL ?>partA/equipment_availability.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='equipment_availability.php'?'active':'' ?>">
        <span>🧯</span> Equipment
        <?php if ($_navExpiring > 0): ?>
        <span style="margin-left:auto;background:#e67e22;color:white;font-size:10px;font-weight:700;
                     padding:2px 6px;border-radius:10px;line-height:1.4;"><?= $_navExpiring ?></span>
        <?php endif; ?>
    </a>
    <a href="<?= BASE_URL ?>partA/training_records.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='training_records.php'?'active':'' ?>">
        <span>🎓</span> Training Records
    </a>
    <a href="<?= BASE_URL ?>partA/mock_drill.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='mock_drill.php'?'active':'' ?>">
        <span>🏋️</span> Mock Drills
    </a>
    <a href="<?= BASE_URL ?>partA/suggestions.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='suggestions.php'?'active':'' ?>">
        <span>💡</span> Suggestions
    </a>

    <div class="nav-section-label">Part B — Documents</div>
    <a href="<?= BASE_URL ?>partB/static_documents.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='static_documents.php'?'active':'' ?>">
        <span>📁</span> Static Documents
    </a>

    <div class="nav-section-label">Admin</div>
    <a href="<?= BASE_URL ?>activity_log.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='activity_log.php'?'active':'' ?>">
        <span>📜</span> Activity Log
    </a>
    <a href="<?= BASE_URL ?>change_password.php" class="nav-link <?= basename($_SERVER['PHP_SELF'])=='change_password.php'?'active':'' ?>">
        <span>🔒</span> Change Password
    </a>

    <div class="sidebar-footer">
        <span>👤 <?= htmlspecialchars((isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'Admin')) ?></span>
        <a href="<?= $_pfx ?>logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<!-- Live badge polling: refresh the sidebar badge every 60 seconds -->
<script>
(function () {
    const API = '<?= htmlspecialchars($_apiPath) ?>';

    function pollBadge() {
        fetch(API)
            .then(r => r.json())
            .then(data => {
                if (!data.ok) return;
                document.querySelectorAll('[data-notif-badge]').forEach(el => {
                    el.textContent  = data.unread;
                    el.style.display = data.unread > 0 ? '' : 'none';
                });
            })
            .catch(() => {}); // silent fail
    }

    // Poll every 60 seconds
    setInterval(pollBadge, 60_000);
})();
</script>
