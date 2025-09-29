<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

// Отдаём no-cache заголовки, чтобы браузер не кэшировал ответ
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$isAuth = isset($_SESSION['customer_id']);
echo json_encode(['authenticated' => $isAuth, 'username' => $_SESSION['customer_username'] ?? null]);
?>


