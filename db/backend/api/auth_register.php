<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = (string)($input['password'] ?? '');

if ($username === '' || !validate_admin_password_policy($password)) {
    echo json_encode(['success' => false, 'message' => 'Неверные данные']);
    exit;
}

$db = get_db_connection();
// Проверка существования
$stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc()) {
    echo json_encode(['success' => false, 'message' => 'Логин занят']);
    exit;
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$role = 'customer';
$stmt = $db->prepare('INSERT INTO users (username, password, role) VALUES (?,?,?)');
$stmt->bind_param('sss', $username, $hash, $role);
$stmt->execute();

echo json_encode(['success' => true]);
?>


