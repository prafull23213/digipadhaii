<?php
require_once __DIR__ . '/includes/auth.php';

// Destroy session and go to login
$_SESSION = [];
session_destroy();
header("Location: /digipadhai/login.php");
exit;
?>
