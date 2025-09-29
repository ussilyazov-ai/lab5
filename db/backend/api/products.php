<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../includes/db.php';

$db = get_db_connection();

$category = isset($_GET['category']) ? trim($_GET['category']) : null;
if ($category) {
    $stmt = $db->prepare('SELECT id, name, description, price, image, category FROM products WHERE category = ? ORDER BY id DESC');
    $stmt->bind_param('s', $category);
} else {
    $stmt = $db->prepare('SELECT id, name, description, price, image, category FROM products ORDER BY id DESC');
}

$stmt->execute();
$items = fetch_all_assoc($stmt);

echo json_encode(['success' => true, 'data' => $items], JSON_UNESCAPED_UNICODE);
?>

