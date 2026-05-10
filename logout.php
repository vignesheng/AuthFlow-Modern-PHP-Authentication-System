<?php
require_once 'config.php';

// Destroy the session completely
$_SESSION = [];
session_destroy();

// Redirect to login
header("Location: index.php");
exit();
?>
