<?php
// logout.php
if (session_status()===PHP_SESSION_NONE) session_start();
unset($_SESSION['user']);
// Keep cart intact
header('Location: /index.php'); exit;
