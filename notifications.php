<?php

require_once 'db.php';
require_once 'notification_helpers.php';
requireLogin();

// Fetch only non-dismissed notifications
$notifications = fetchAllNotifications($pdo);
$unreadCount   = array_sum(array_map(function($n){ return !$n['is_read'] ? 1 : 0; }, $notifications));

// Summary stats (still queried live — these are read-only display cards)
$expired      = $pdo->query("SELECT COUNT(*) FROM equipment_availability WHERE expiry_date < NOW()")->fetchColumn();
$exp30        = $pdo->query("SELECT COUNT(*) FROM equipment_availability WHERE expiry_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 30 DAY)")->fetchColumn();
$exp90        = $pdo->query("SELECT COUNT(*) FROM equipment_availability WHERE expiry_date BETWEEN DATE_ADD(NOW(), INTERVAL 30 DAY) AND DATE_ADD(NOW(), INTERVAL 90 DAY)")->fetchColumn();
$pendingInsp  = $pdo->query("SELECT COUNT(*) FROM inspection_schedule WHERE status='Pending'")->fetchColumn();
$openSugg     = $pdo->query("SELECT COUNT(*) FROM suggestions WHERE status='Open'")->fetchColumn();

$typeIcons  = ['EXPIRY'=>'⏰','INSPECTION'=>'📋','DRILL'=>'🏋️','GENERAL'=>'ℹ️'];
$typeColors = ['EXPIRY'=>'badge-danger','INSPECTION'=>'badge-warning','DRILL'=>'badge-info','GENERAL'=>'badge-secondary'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Notifications &amp; Alerts — Fire Brigade</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
<style>
  /* Smooth transitions on notification rows */
  .notif-row { transition: background 0.25s ease, opacity 0.3s ease; }
  .notif-row.is-read { background: white !important; }
  .notif-row.dismissing { opacity: 0; pointer-events: none; }
</style>
</head>
<body>
<?php include 'assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header">
        <h1>🔔 Notifications &amp; Alerts</h1>
        <span class="date-badge"><?= date('d M Y') ?></span>
    </div>

    <!-- Alert Summary Cards -->
    <div class="stats-grid" style="margin-bottom:24px;">
        <div class="stat-card red">
            <div class="stat-icon">🔴</div>
            <div class="stat-info">
                <span class="stat-num"><?= $expired ?></span>
                <span class="stat-label">Expired Equipment</span>
            </div>
        </div>
        <div class="stat-card orange">
            <div class="stat-icon">⏰</div>
            <div class="stat-info">
                <span class="stat-num"><?= $exp30 ?></span>
                <span class="stat-label">Expiring in 30 Days</span>
            </div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-icon">📅</div>
            <div class="stat-info">
                <span class="stat-num"><?= $exp90 ?></span>
                <span class="stat-label">Expiring in 90 Days</span>
            </div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon">📋</div>
            <div class="stat-info">
                <span class="stat-num"><?= $pendingInsp ?></span>
                <span class="stat-label">Pending Inspections</span>
            </div>
        </div>
        <div class="stat-card purple">
            <div class="stat-icon">💡</div>
            <div class="stat-info">
                <span class="stat-num"><?= $openSugg ?></span>
                <span class="stat-label">Open Suggestions</span>
            </div>
        </div>
        <div class="stat-card <?= $unreadCount > 0 ? 'red' : 'green' ?>">
            <div class="stat-icon">🔔</div>
            <div class="stat-info">
                <span class="stat-num" id="unread-count-card"><?= $unreadCount ?></span>
                <span class="stat-label">Unread Alerts</span>
            </div>
        </div>
    </div>

    <!-- Expiry Watch Table -->
    <?php
    $expiryItems = $pdo->query(
        "SELECT *, DATEDIFF(expiry_date, NOW()) as days_left
           FROM equipment_availability
          WHERE expiry_date <= DATE_ADD(NOW(), INTERVAL 90 DAY)
          ORDER BY expiry_date ASC"
    )->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <?php if (!empty($expiryItems)): ?>
    <div class="table-card" style="margin-bottom:20px;">
        <div class="table-header">
            <h3>⚠️ Equipment Expiry Watch List (Next 90 Days)</h3>
            <a href="partA/equipment_availability.php" class="btn-sm">Manage Equipment →</a>
        </div>
        <table class="data-table">
            <thead><tr><th>#</th><th>Equipment Type</th><th>Location</th><th>Qty</th><th>Expiry Date</th><th>Status</th><th>Condition</th></tr></thead>
            <tbody>
            <?php foreach ($expiryItems as $i => $eq):
                $d = (int)$eq['days_left'];
                if ($d < 0)       { $label = 'EXPIRED ('  . abs($d) . 'd ago)'; $cls = 'badge-danger'; }
                elseif ($d === 0) { $label = 'EXPIRES TODAY';                    $cls = 'badge-danger'; }
                elseif ($d <= 30) { $label = 'Expires in ' . $d . ' days';      $cls = 'badge-warning'; }
                else              { $label = 'Expires in ' . $d . ' days';      $cls = 'badge-info'; }
            ?>
            <tr style="<?= $d < 0 ? 'background:#fff5f5;' : ($d <= 30 ? 'background:#fffbf0;' : '') ?>">
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($eq['equipment_type']) ?></td>
                <td><?= htmlspecialchars((isset($eq['location']) ? $eq['location'] : '-')) ?></td>
                <td><?= $eq['quantity'] ?></td>
                <td><?= date('d M Y', strtotime($eq['expiry_date'])) ?></td>
                <td><span class="badge <?= $cls ?>"><?= $label ?></span></td>
                <td><?= htmlspecialchars($eq['condition_status']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Notifications List -->
    <div class="table-card">
        <div class="table-header">
            <h3>All Notifications (<span id="notif-total"><?= count($notifications) ?></span>)</h3>
            <div style="display:flex;gap:8px;">
                <?php if ($unreadCount > 0): ?>
                <button class="btn-sm" style="background:#27ae60;" onclick="markAllRead()">✔ Mark All Read</button>
                <?php endif; ?>
                <button class="btn-sm" style="background:#c0392b;" onclick="confirmDismissAll()">✕ Dismiss All</button>
            </div>
        </div>

        <?php if (empty($notifications)): ?>
            <p class="empty-msg" id="empty-msg">No notifications at this time.</p>
        <?php else: ?>
        <p class="empty-msg" id="empty-msg" style="display:none;">No notifications at this time.</p>
        <div id="notif-list" style="display:flex;flex-direction:column;gap:0;">
        <?php foreach ($notifications as $n):
            $isUnread = !$n['is_read'];
        ?>
        <div class="notif-row <?= $isUnread ? '' : 'is-read' ?>"
             id="notif-<?= $n['id'] ?>"
             data-id="<?= $n['id'] ?>"
             style="display:flex;align-items:flex-start;gap:14px;padding:12px 16px;
                    border-bottom:1px solid #f0f0f0;
                    background:<?= $isUnread ? '#fffef5' : 'white' ?>;">

            <span style="font-size:20px;margin-top:2px;"><?= (isset($typeIcons[$n['type']]) ? $typeIcons[$n['type']] : 'ℹ️') ?></span>

            <div style="flex:1;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px;">
                    <span class="badge <?= (isset($typeColors[$n['type']]) ? $typeColors[$n['type']] : 'badge-secondary') ?>"><?= $n['type'] ?></span>
                    <?php if ($isUnread): ?>
                    <span class="badge badge-warning new-badge" style="font-size:9px;">NEW</span>
                    <?php endif; ?>
                    <span style="font-size:11px;color:#999;"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></span>
                </div>
                <p style="font-size:13.5px;color:#333;margin:0;"><?= htmlspecialchars($n['message']) ?></p>
            </div>

            <!-- Action buttons -->
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <?php if ($isUnread): ?>
                <button class="btn-sm read-btn"
                        style="font-size:11px;padding:4px 9px;background:#27ae60;"
                        onclick="markRead(<?= $n['id'] ?>, this)"
                        title="Mark as read">✔</button>
                <?php endif; ?>
                <button class="btn-delete dismiss-btn"
                        style="font-size:11px;padding:4px 9px;"
                        onclick="dismissOne(<?= $n['id'] ?>, this)"
                        title="Dismiss">✕</button>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/main.js"></script>
<script>
/* ─────────────────────────────────────────────────────────────────────────────
   Notification page JS
   All mutations happen in-place — no page reload, no duplication.
───────────────────────────────────────────────────────────────────────────── */

const API = 'api/notifications.php';

/** POST to the API and return parsed JSON */
async function notifAPI(action, id = null) {
    const body = new URLSearchParams({ action });
    if (id) body.append('id', id);
    const res  = await fetch(API, { method: 'POST', body });
    return res.json();
}

/** Update the sidebar badge and the summary card */
function updateBadges(unread) {
    // Sidebar badge (rendered by nav.php — update if present)
    document.querySelectorAll('[data-notif-badge]').forEach(el => {
        el.textContent = unread;
        el.style.display = unread > 0 ? '' : 'none';
    });
    // Summary card inside this page
    const card = document.getElementById('unread-count-card');
    if (card) card.textContent = unread;
}

/** Show the empty-state message if no rows remain */
function checkEmpty() {
    const list = document.getElementById('notif-list');
    const msg  = document.getElementById('empty-msg');
    const total = document.getElementById('notif-total');
    if (!list) return;
    const visible = list.querySelectorAll('.notif-row:not(.dismissing)').length;
    if (total) total.textContent = visible;
    if (msg)   msg.style.display = visible === 0 ? '' : 'none';
}

/** Mark a single notification as read (no reload) */
async function markRead(id, btn) {
    const row = document.getElementById('notif-' + id);
    if (!row) return;

    // Optimistic UI update
    row.style.background = 'white';
    row.classList.add('is-read');
    const newBadge = row.querySelector('.new-badge');
    if (newBadge) newBadge.remove();
    if (btn) btn.remove(); // remove the ✔ button

    const data = await notifAPI('read', id);
    if (data.ok) updateBadges(data.unread);
}

/** Mark ALL notifications as read */
async function markAllRead() {
    document.querySelectorAll('.notif-row').forEach(row => {
        row.style.background = 'white';
        row.classList.add('is-read');
        const b = row.querySelector('.new-badge');  if (b) b.remove();
        const r = row.querySelector('.read-btn');   if (r) r.remove();
    });
    const data = await notifAPI('readall');
    if (data.ok) updateBadges(0);
}

/** Soft-dismiss a single notification (slide out then remove from DOM) */
async function dismissOne(id, btn) {
    const row = document.getElementById('notif-' + id);
    if (!row) return;

    row.classList.add('dismissing'); // fade via CSS transition

    const data = await notifAPI('dismiss', id);
    if (data.ok) {
        setTimeout(() => { row.remove(); checkEmpty(); }, 320);
        updateBadges(data.unread);
    } else {
        row.classList.remove('dismissing'); // revert on error
    }
}

/** Dismiss ALL notifications */
async function confirmDismissAll() {
    if (!confirm('Dismiss all notifications? They will no longer appear.')) return;
    document.querySelectorAll('.notif-row').forEach(row => row.classList.add('dismissing'));
    const data = await notifAPI('dismissall');
    if (data.ok) {
        setTimeout(() => {
            document.querySelectorAll('.notif-row').forEach(r => r.remove());
            checkEmpty();
            updateBadges(0);
        }, 320);
    }
}
</script>
</body>
</html>
