<?php
/**
 * admin/auth_guard.php
 * Include at the top of every admin page to protect it.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: /admin/login.php'); exit;
}
require_once __DIR__ . '/../config/database.php';
