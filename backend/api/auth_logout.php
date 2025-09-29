<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

unset($_SESSION['customer_id'], $_SESSION['customer_username'], $_SESSION['customer_role']);
session_regenerate_id(true);
echo json_encode(['success' => true]);
?>


