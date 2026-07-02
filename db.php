<?php
// ─── Database Connection (PHP 5.3+ compatible via PDO) ───────────────────────
session_start();

define('BASE_URL', '/main/');

// ── Connection settings ── edit these to match your XAMPP setup ──────────────
$db_host = 'localhost';
$db_name = 'firebrigade_db';
$db_user = 'root';
$db_pass = '';   // default XAMPP password is blank
// ─────────────────────────────────────────────────────────────────────────────

try {
    $pdo = new PDO(
        'mysql:host=' . $db_host . ';dbname=' . $db_name . ';charset=utf8',
        $db_user,
        $db_pass,
        array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        )
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}

$title = "Fire Brigade";

/* ─── Auth helper ────────────────────────────────────────────── */
function requireLogin() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        $inSub  = (strpos($script, '/partA/') !== false || strpos($script, '/partB/') !== false);
        header('Location: ' . ($inSub ? '../' : '') . 'index.php');
        exit();
    }
}

/* ─── Activity Logger ────────────────────────────────────────── */
function logActivity($pdo, $action, $module, $record_id = null, $details = '') {
    $user = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'system';
    $ip   = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    try {
        $pdo->prepare("INSERT INTO activity_log (admin_user, action, module, record_id, details, ip_address) VALUES (?,?,?,?,?,?)")
            ->execute(array($user, $action, $module, $record_id, $details, $ip));
    } catch (Exception $e) { /* silent fail */ }
}

/* ─── Notification helpers ─── */
require_once __DIR__ . '/notification_helpers.php';
