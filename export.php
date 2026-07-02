<?php
require_once 'db.php';
requireLogin();

$table = (isset($_GET['table']) ? $_GET['table'] : '');

$allowed = [
    'fire_incidents'        => ['fire_incidents',      ['id','incident_date','location','description','cause','damage_details','action_taken','reported_by','created_at']],
    'inspection_schedule'   => ['inspection_schedule', ['id','inspection_date','area_inspected','inspected_by','status','remarks','next_inspection_date','created_at']],
    'firemen_deployment'    => ['firemen_deployment',  ['id','fireman_name','rank','shift','deployment_date','post_location','contact_number','created_at']],
    'equipment_availability'=> ['equipment_availability',['id','equipment_type','quantity','location','manufacture_date','expiry_date','condition_status','last_checked','created_at']],
    'training_records'      => ['training_records',    ['id','training_date','employee_name','department','employee_id','training_type','trainer_name','remarks','created_at']],
    'mock_drills'           => ['mock_drills',         ['id','drill_date','drill_type','location','participants_count','duration_minutes','conducted_by','observations','outcome','created_at']],
    'suggestions'           => ['suggestions',         ['id','incident_ref','suggestion_date','suggested_by','subject','description','priority','status','created_at']],
];

if (!isset($allowed[$table])) {
    die('Invalid table.');
}

[$tbl, $cols] = $allowed[$table];

$rows = $pdo->query("SELECT * FROM `$tbl` ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
logActivity($pdo, 'EXPORT', $table, null, 'CSV exported: ' . count($rows) . ' rows');

$filename = $tbl . '_export_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');

// Header row
fputcsv($out, $cols);

foreach ($rows as $row) {
    $line = [];
    foreach ($cols as $col) {
        $line[] = (isset($row[$col]) ? $row[$col] : '');
    }
    fputcsv($out, $line);
}

fclose($out);
exit();
?>
