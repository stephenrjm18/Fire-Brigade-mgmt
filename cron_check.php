<?php
/**
 * cron_check.php
 * ─────────────────────────────────────────────────────────────────────────────
 * This file is the ONLY place where equipment-expiry notifications are
 * generated automatically.  It should be executed by a scheduled task,
 * NOT by including it in user-facing pages.
 *
 * ── XAMPP / Windows Task Scheduler ──────────────────────────────────────────
 * Create a Scheduled Task that runs daily (e.g. 06:00):
 *   Program : C:\xampp\php\php.exe
 *   Arguments: C:\xampp\htdocs\firebrigade\cron_check.php
 *
 * ── Linux / Mac (crontab -e) ────────────────────────────────────────────────
 *   0 6 * * * /usr/bin/php /var/www/html/firebrigade/cron_check.php >> /var/log/firebrigade_cron.log 2>&1
 *
 * ── Manual test from browser (protect with a secret token) ──────────────────
 *   http://localhost/firebrigade/cron_check.php?token=CHANGE_THIS_SECRET
 * ─────────────────────────────────────────────────────────────────────────────
 */

// ── Security: allow CLI runs freely; browser runs need a token ───────────────
define('CRON_SECRET', 'CHANGE_THIS_SECRET');   // <-- change before going live

$isCli     = (php_sapi_name() === 'cli');
$tokenOk   = isset($_GET['token']) && $_GET['token'] === CRON_SECRET;

if (!$isCli && !$tokenOk) {
    http_response_code(403);
    exit("Forbidden\n");
}

require_once __DIR__ . '/db.php';               // provides $pdo
require_once __DIR__ . '/notification_helpers.php';

$log = [];

// ── 1. Equipment expiry check ─────────────────────────────────────────────────
$created = checkExpiringEquipment($pdo);
$log[]   = "[" . date('Y-m-d H:i:s') . "] Equipment expiry check: {$created} new notification(s) created.";

// ── 2. Add more checks here as needed ─────────────────────────────────────────
// e.g. checkOverdueDrills($pdo);
// e.g. checkPendingInspections($pdo);

// ── Output ─────────────────────────────────────────────────────────────────────
foreach ($log as $line) {
    echo $line . "\n";
}
