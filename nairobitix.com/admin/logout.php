<?php
include_once '../includes/config.php';
session_destroy();
header('Location: ' . BASE_URL . 'admin/login');
exit;
?>
