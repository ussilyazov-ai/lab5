<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['customer_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Не авторизованы']);
    exit;
}

$db = get_db_connection();
$uid = (int)$_SESSION['customer_id'];

// Гарантируем наличие колонок email/phone/full_name (на случай раннего импорта без миграции)
@$db->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS email VARCHAR(150) NULL");
@$db->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(32) NULL");
@$db->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(150) NULL");

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $db->prepare('SELECT username, email, phone, full_name FROM users WHERE id = ?');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    echo json_encode(['success' => true, 'data' => $row]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$full_name = trim($input['full_name'] ?? '');
$stmt = $db->prepare('UPDATE users SET email = ?, phone = ?, full_name = ? WHERE id = ?');
$stmt->bind_param('sssi', $email, $phone, $full_name, $uid);
$stmt->execute();
echo json_encode(['success' => true]);
?>


