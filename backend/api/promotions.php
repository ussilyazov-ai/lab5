<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

$db = get_db_connection();
$sql = 'SELECT id, title, description, image, start_date, end_date, category, discount_percent FROM active_promotions ORDER BY id DESC';
$stmt = $db->prepare($sql);
$stmt->execute();
$items = fetch_all_assoc($stmt);

echo json_encode(['success' => true, 'data' => $items], JSON_UNESCAPED_UNICODE);
?>

