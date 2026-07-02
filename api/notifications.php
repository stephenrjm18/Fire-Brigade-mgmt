<?php
/**
 * api/notifications.php
 * ─────────────────────────────────────────────────────────────────────────────
 * JSON AJAX endpoint consumed by the frontend JavaScript.
 * All state changes (read, dismiss) go through here.
 * Returns JSON so the page never needs a full reload.
 *
 * Accepted POST body (application/json or form-encoded):
 *   { "action": "read",         "id": 5       }
 *   { "action": "readall"                      }
 *   { "action": "dismiss",      "id": 5       }
 *   { "action": "dismissall"                   }
 *   { "action": "count"                        }   ← for badge polling
 * ─────────────────────────────────────────────────────────────────────────────
 */

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../notification_helpers.php';

requireLogin();

header('Content-Type: application/json');

// Accept both JSON body and regular POST
$body   = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) { $body = array(); }
$action_post = isset($_POST['action']) ? $_POST['action'] : (isset($body['action']) ? $body['action'] : null);
$action = isset($action_post) ? $action_post : (isset($_GET['action']) ? $_GET['action'] : '');
$id     = isset($_POST['id'])       ? (int)$_POST['id']
        : (isset($body['id'])       ? (int)$body['id']
        : (isset($_GET['id'])       ? (int)$_GET['id'] : 0));

switch ($action) {

    case 'read':
        if ($id <= 0) { echo json_encode(['ok' => false, 'error' => 'Missing id']); exit; }
        markNotificationRead($pdo, $id);
        echo json_encode(['ok' => true, 'unread' => getUnreadCount($pdo)]);
        break;

    case 'readall':
        markAllNotificationsRead($pdo);
        echo json_encode(['ok' => true, 'unread' => 0]);
        break;

    case 'dismiss':
        if ($id <= 0) { echo json_encode(['ok' => false, 'error' => 'Missing id']); exit; }
        dismissNotification($pdo, $id);
        echo json_encode(['ok' => true, 'unread' => getUnreadCount($pdo)]);
        break;

    case 'dismissall':
        dismissAllNotifications($pdo);
        echo json_encode(['ok' => true, 'unread' => 0]);
        break;

    case 'count':
        echo json_encode(['ok' => true, 'unread' => getUnreadCount($pdo)]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Unknown action']);
        break;
}
