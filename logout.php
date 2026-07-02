<?php
require_once 'db.php';
if (isset($_SESSION['admin_logged_in'])) {
    logActivity($pdo, 'LOGOUT', 'auth', null, 'User logged out');
}
session_destroy();
header('Location: index.php');
exit();
?>
