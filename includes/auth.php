<?php

// Start a session if one has not already started.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether a user is logged in.
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Require the user to log in.
function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: /food-ordering-system/auth/login.php");
        exit();
    }
}

// Check the user's role.
function hasRole($role)
{
    return isLoggedIn()
        && isset($_SESSION['role'])
        && $_SESSION['role'] === $role;
}

// Restrict access to a specific role.
function requireRole($role)
{
    requireLogin();

    if (!hasRole($role)) {
        http_response_code(403);
        exit("Access denied. You do not have permission to view this page.");
    }
}

?>