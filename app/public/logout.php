<?php
require_once __DIR__ . '/../helpers/session_helper.php';
if (session_status() === PHP_SESSION_NONE) session_start();
session_unset();
session_destroy();
header("Location: /facoms/");
exit;
?>