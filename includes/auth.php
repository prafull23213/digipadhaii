<?php
// Start session and helper functions for login check

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /digipadhai/login.php");
        exit;
    }
}

// Check if user has a specific role (admin / teacher / student)
function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        header("Location: /digipadhai/dashboard.php");
        exit;
    }
}

// Get current logged-in user id
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

// Get current role
function current_role() {
    return $_SESSION['role'] ?? null;
}
?>
