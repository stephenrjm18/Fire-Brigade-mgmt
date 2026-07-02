<?php

/* ═══ 1. CORE WRITE HELPERS ════════════════════════════════════════════════ */

/**
 * Create a notification only if one does not already exist for the same
 * (ref_table, ref_id, type) that is still active (not dismissed).
 *
 * @param  PDO         $pdo
 * @param  string      $type       EXPIRY | INSPECTION | DRILL | GENERAL
 * @param  string      $message
 * @param  string|null $ref_table
 * @param  int|null    $ref_id
 * @return bool  true = inserted, false = duplicate skipped
 */
function createNotification($pdo, $type, $message, $ref_table = null, $ref_id = null) {
    try {
        if ($ref_table !== null && $ref_id !== null) {
            $exists = $pdo->prepare(
                "SELECT COUNT(*) FROM notifications
                  WHERE type      = ?
                    AND ref_table = ?
                    AND ref_id    = ?
                    AND dismissed = 0"
            );
            $exists->execute(array($type, $ref_table, $ref_id));
            if ((int)$exists->fetchColumn() > 0) {
                return false;
            }
        }

        $pdo->prepare(
            "INSERT INTO notifications (type, message, ref_table, ref_id, is_read, dismissed)
             VALUES (?, ?, ?, ?, 0, 0)"
        )->execute(array($type, $message, $ref_table, $ref_id));

        return true;
    } catch (Exception $e) {
        error_log('createNotification error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Mark a single notification as read.
 */
function markNotificationRead($pdo, $id) {
    try {
        $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")
            ->execute(array($id));
    } catch (Exception $e) {
        error_log('markNotificationRead error: ' . $e->getMessage());
    }
}

/**
 * Mark ALL non-dismissed notifications as read.
 */
function markAllNotificationsRead($pdo) {
    try {
        $pdo->exec("UPDATE notifications SET is_read = 1 WHERE dismissed = 0");
    } catch (Exception $e) {
        error_log('markAllNotificationsRead error: ' . $e->getMessage());
    }
}

/**
 * Soft-dismiss a notification.
 */
function dismissNotification($pdo, $id) {
    try {
        $pdo->prepare("UPDATE notifications SET dismissed = 1, is_read = 1 WHERE id = ?")
            ->execute(array($id));
    } catch (Exception $e) {
        error_log('dismissNotification error: ' . $e->getMessage());
    }
}

/**
 * Dismiss ALL notifications.
 */
function dismissAllNotifications($pdo) {
    try {
        $pdo->exec("UPDATE notifications SET dismissed = 1, is_read = 1");
    } catch (Exception $e) {
        error_log('dismissAllNotifications error: ' . $e->getMessage());
    }
}

/* ═══ 2. READ HELPERS ══════════════════════════════════════════════════════ */

/**
 * Return count of unread, non-dismissed notifications.
 */
function getUnreadCount($pdo) {
    try {
        return (int)$pdo->query(
            "SELECT COUNT(*) FROM notifications WHERE is_read = 0 AND dismissed = 0"
        )->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Fetch N most-recent non-dismissed notifications.
 */
function getRecentNotifications($pdo, $limit = 10) {
    try {
        $stmt = $pdo->prepare(
            "SELECT * FROM notifications
              WHERE dismissed = 0
              ORDER BY is_read ASC, created_at DESC
              LIMIT ?"
        );
        $stmt->execute(array($limit));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return array();
    }
}

// Alias kept for backward compatibility
function fetchRecentNotifications($pdo, $limit = 10) {
    return getRecentNotifications($pdo, $limit);
}

/**
 * Fetch ALL non-dismissed notifications.
 */
function fetchAllNotifications($pdo) {
    try {
        return $pdo->query(
            "SELECT * FROM notifications
              WHERE dismissed = 0
              ORDER BY is_read ASC, created_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return array();
    }
}

/* ═══ 3. EVENT GENERATORS ══════════════════════════════════════════════════ */

/**
 * Scan equipment_availability and create EXPIRY notifications.
 */
function checkExpiringEquipment($pdo) {
    $created = 0;
    try {
        $items = $pdo->query(
            "SELECT * FROM equipment_availability
              WHERE expiry_date <= DATE_ADD(NOW(), INTERVAL 30 DAY)"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as $item) {
            $days = (int)round((strtotime($item['expiry_date']) - time()) / 86400);
            if ($days < 0) {
                $msg = "EXPIRED: " . $item['equipment_type'] . " at " . $item['location']
                     . " expired " . abs($days) . " day(s) ago.";
            } else {
                $msg = "EXPIRY ALERT: " . $item['equipment_type'] . " at " . $item['location']
                     . " expires in " . $days . " day(s).";
            }

            $inserted = createNotification(
                $pdo, 'EXPIRY', $msg,
                'equipment_availability', (int)$item['id']
            );
            if ($inserted) { $created++; }
        }
    } catch (Exception $e) {
        error_log('checkExpiringEquipment error: ' . $e->getMessage());
    }
    return $created;
}

/**
 * Create an INSPECTION notification for a new inspection.
 */
function notifyNewInspection($pdo, $inspectionId, $description) {
    createNotification(
        $pdo,
        'INSPECTION',
        "New inspection scheduled: " . $description,
        'inspection_schedule',
        (int)$inspectionId
    );
}

/**
 * Create a DRILL notification for a new mock drill.
 */
function notifyNewDrill($pdo, $drillId, $description) {
    createNotification(
        $pdo,
        'DRILL',
        "Mock drill recorded: " . $description,
        'mock_drill',
        (int)$drillId
    );
}
