<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['customer_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Не авторизованы']);
    exit;
}

$db = get_db_connection();
$uid = (int)$_SESSION['customer_id'];

$sql = 'SELECT id, total_price, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC';
$stmt = $db->prepare($sql);
$stmt->bind_param('i', $uid);
$stmt->execute();
$orders = fetch_all_assoc($stmt);

echo json_encode(['success' => true, 'data' => $orders]);
?>


