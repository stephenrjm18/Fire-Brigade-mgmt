<?php
require_once 'db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim((isset($_POST['username']) ? $_POST['username'] : ''));
    $pass = trim((isset($_POST['password']) ? $_POST['password'] : ''));
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? AND password = MD5(?)");
    $stmt->execute([$user, $pass]);
    $admin = $stmt->fetch();
    if ($admin) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $admin['username'];
        logActivity($pdo, 'LOGIN', 'auth', $admin['id'], 'User logged in');
        header('Location: dashboard.php');
        exit();
    } else {
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fire Brigade Management System — Login</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/print.css" media="print">
</head>
<body class="login-body">


<div class="login-wrapper">
    <div class="login-brand">
        <div class="fire-icon">🔥</div>
        <div class="brand-text">
            <span class="brand-title">FIRE BRIGADE</span>
            <span class="brand-sub">Digital Management System</span>
        </div>
    </div>

    <div class="login-card">
        <h2>Authorised Access Only</h2>
        <p class="login-desc">Enter your credentials to access the Fire Brigade portal.</p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Enter username" required autocomplete="off">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn-login">Login →</button>
        </form>

        <div class="login-footer">HVF Fire Brigade Section &bull; <?= date('Y') ?></div>
    </div>
</div>

<script src="assets/js/main.js"></script>
</body>
</html>
