<?php
require_once '../db.php';
requireLogin();

$table   = (isset($_GET['table']) ? $_GET['table'] : '');
$id      = (int)((isset($_GET['id']) ? $_GET['id'] : 0));
$back    = (isset($_GET['back']) ? $_GET['back'] : '../dashboard.php');

// Whitelist of allowed tables and their editable fields
$allowed = [
    'fire_incidents' => [
        'fields' => ['incident_date','location','description','cause','damage_details','action_taken','reported_by'],
        'types'  => ['date','text','textarea','text','textarea','textarea','text'],
        'labels' => ['Incident Date','Location','Description','Cause','Damage Details','Action Taken','Reported By'],
        'title'  => 'Fire Incident Report',
    ],
    'inspection_schedule' => [
        'fields' => ['inspection_date','area_inspected','inspected_by','status','remarks','next_inspection_date'],
        'types'  => ['date','text','text','select:Scheduled|Completed|Pending','textarea','date'],
        'labels' => ['Inspection Date','Area Inspected','Inspected By','Status','Remarks','Next Inspection Date'],
        'title'  => 'Inspection Schedule',
    ],
    'firemen_deployment' => [
        'fields' => ['fireman_name','rank','shift','deployment_date','post_location','contact_number'],
        'types'  => ['text','text','select:Morning|Afternoon|Night','date','text','text'],
        'labels' => ['Fireman Name','Rank / Designation','Shift','Deployment Date','Post / Location','Contact Number'],
        'title'  => 'Firemen Deployment',
    ],
    'equipment_availability' => [
        'fields' => ['equipment_type','quantity','location','manufacture_date','expiry_date','condition_status','last_checked'],
        'types'  => ['select:Fire Extinguisher|Dry Chemical Powder|CO2 Type A|CO2 Type B|CO2 Type C|Mechanical Foam','number','text','date','date','select:Good|Fair|Needs Replacement','date'],
        'labels' => ['Equipment Type','Quantity','Location / Post','Manufacture Date','Expiry Date','Condition','Last Checked'],
        'title'  => 'Equipment Availability',
    ],
    'training_records' => [
        'fields' => ['training_date','employee_name','department','employee_id','training_type','trainer_name','remarks'],
        'types'  => ['date','text','text','text','text','text','textarea'],
        'labels' => ['Training Date','Employee Name','Department','Employee ID','Training Type','Trainer Name','Remarks'],
        'title'  => 'Training Record',
    ],
    'mock_drills' => [
        'fields' => ['drill_date','drill_type','location','participants_count','duration_minutes','conducted_by','observations','outcome'],
        'types'  => ['date','text','text','number','number','text','textarea','select:Satisfactory|Needs Improvement|Unsatisfactory'],
        'labels' => ['Drill Date','Drill Type','Location','No. of Participants','Duration (minutes)','Conducted By','Observations','Outcome'],
        'title'  => 'Mock Drill',
    ],
    'suggestions' => [
        'fields' => ['suggestion_date','incident_ref','suggested_by','subject','description','priority','status'],
        'types'  => ['date','text','text','text','textarea','select:High|Medium|Low','select:Open|Under Review|Implemented|Rejected'],
        'labels' => ['Suggestion Date','Incident Reference','Suggested By','Subject','Description','Priority','Status'],
        'title'  => 'Suggestion / Recommendation',
    ],
];

if (!isset($allowed[$table]) || $id <= 0) {
    header('Location: ../dashboard.php');
    exit();
}

$def = $allowed[$table];

// Fetch existing record
$row = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
$row->execute([$id]);
$row = $row->fetch(PDO::FETCH_ASSOC);
if (!$row) { header('Location: ' . $back); exit(); }

$msg = '';

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sets = [];
    $vals = [];
    foreach ($def['fields'] as $f) {
        $sets[] = "`$f` = ?";
        $vals[] = (isset($_POST[$f]) ? $_POST[$f] : null);
    }
    $vals[] = $id;
    $sql = "UPDATE `$table` SET " . implode(', ', $sets) . " WHERE id = ?";
    $pdo->prepare($sql)->execute($vals);
    logActivity($pdo, 'EDIT', $table, $id, 'Record updated');
    $msg = 'Record updated successfully.';
    // Refresh row
    $stmt = $pdo->prepare("SELECT * FROM `$table` WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit <?= htmlspecialchars($def['title']) ?> — Fire Brigade</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/print.css" media="print">
</head>
<body>
<?php include '../assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header">
        <h1>✏️ Edit — <?= htmlspecialchars($def['title']) ?></h1>
        <a href="<?= htmlspecialchars($back) ?>" class="btn-sm">← Back</a>
    </div>
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="form-card">
        <h3>Update Record #<?= $id ?></h3>
        <form method="POST">
            <div class="form-grid">
            <?php foreach ($def['fields'] as $idx => $field):
                $type  = $def['types'][$idx];
                $label = $def['labels'][$idx];
                $val   = htmlspecialchars((isset($row[$field]) ? $row[$field] : ''));
                $isTextarea = $type === 'textarea';
                $isSelect   = strpos($type, 'select:') === 0;
                $isFullWidth = $isTextarea;
            ?>
                <div class="form-group <?= $isFullWidth ? 'full' : '' ?>">
                    <label><?= htmlspecialchars($label) ?></label>
                    <?php if ($isTextarea): ?>
                        <textarea name="<?= $field ?>"><?= $val ?></textarea>
                    <?php elseif ($isSelect): ?>
                        <?php $options = explode('|', str_replace('select:', '', $type)); ?>
                        <select name="<?= $field ?>">
                            <?php foreach ($options as $opt): ?>
                            <option value="<?= htmlspecialchars($opt) ?>" <?= ($row[$field]==$opt)?'selected':'' ?>><?= htmlspecialchars($opt) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="<?= htmlspecialchars($type) ?>" name="<?= $field ?>" value="<?= $val ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            </div>
            <button type="submit" class="btn-primary">💾 Save Changes</button>
            <a href="<?= htmlspecialchars($back) ?>" style="margin-left:12px;color:#999;font-size:13px;">Cancel</a>
        </form>
    </div>
</div>
<script src="../assets/js/main.js"></script>
</body>
</html>
