<?php
require_once 'db.php';
requireLogin();
$msg = ''; $msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current  = (isset($_POST['current_password']) ? $_POST['current_password'] : '');
    $new      = (isset($_POST['new_password']) ? $_POST['new_password'] : '');
    $confirm  = (isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '');

    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? AND password = MD5(?)");
    $stmt->execute([$_SESSION['admin_username'], $current]);
    $admin = $stmt->fetch();

    if (!$admin) {
        $msg = 'Current password is incorrect.'; $msg_type = 'danger';
    } elseif (strlen($new) < 6) {
        $msg = 'New password must be at least 6 characters.'; $msg_type = 'danger';
    } elseif ($new !== $confirm) {
        $msg = 'New passwords do not match.'; $msg_type = 'danger';
    } else {
        $pdo->prepare("UPDATE admin SET password = MD5(?) WHERE username = ?")
            ->execute([$new, $_SESSION['admin_username']]);
        $msg = 'Password changed successfully.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Change Password — Fire Brigade</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
</head>
<body>
<?php include 'assets/nav.php'; ?>
<div class="main-content">
    <div class="page-header">
        <h1>🔒 Change Password</h1>
        <span class="date-badge"><?= date('d M Y') ?></span>
    </div>
    <?php if ($msg): ?><div class="alert alert-<?= $msg_type ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="form-card" style="max-width:480px;">
        <h3>Update Admin Password</h3>
        <form method="POST">
            <div class="form-grid" style="grid-template-columns:1fr;">
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>New Password *</label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Confirm New Password *</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>
            <button type="submit" class="btn-primary">🔒 Change Password</button>
        </form>
    </div>
</div>
<script src="assets/js/main.js"></script>
</body>
</html>
