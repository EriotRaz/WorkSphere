<?php
/**
 * WorkSphere - Auth Guard
 * Centralized authentication check for protected pages.
 * Usage: require 'templates/auth_guard.php';
 * Optional: $requireRole = 'admin'; to require a specific role.
 */

$requireRole = $requireRole ?? null;

if (!isLoggedIn()) {
    redirect('/login.php');
}

if ($requireRole !== null && ($_SESSION['role'] ?? 'user') !== $requireRole) {
    redirect('/index.php');
}
