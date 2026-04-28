<?php
// includes/auth.php
// Session management and login helpers

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

function isStaff() {
    startSession();
    return isset($_SESSION['role']) && $_SESSION['role'] === 'Staff';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /login.php");
        exit();
    }
}

function requireStaff() {
    if (!isStaff()) {
        header("Location: /index.php");
        exit();
    }
}

function getCurrentUserId() {
    startSession();
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUserName() {
    startSession();
    return $_SESSION['name'] ?? 'Guest';
}

function getCurrentUserRole() {
    startSession();
    return $_SESSION['role'] ?? null;
}
?>
