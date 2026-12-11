<?php
// Simple session helper
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['id']);
}

function require_role($role) {
    if (!is_logged_in() || !isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        header("Location: /facoms/");
        exit;
    }
}

function current_user_id() {
    return $_SESSION['id'] ?? null;
}

function current_user_role() {
    return $_SESSION['role'] ?? null;
}
?>