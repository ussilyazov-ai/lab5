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

if ($username === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Пустые данные']);
    exit;
}

$db = get_db_connection();
$stmt = $db->prepare('SELECT id, password, role FROM users WHERE username = ?');
$stmt->bind_param('s', $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row || !password_verify($password, $row['password'])) {
    echo json_encode(['success' => false, 'message' => 'Неверный логин или пароль']);
    exit;
}

$_SESSION['customer_id'] = (int)$row['id'];
$_SESSION['customer_username'] = $username;
$_SESSION['customer_role'] = $row['role'];
session_regenerate_id(true);

echo json_encode(['success' => true, 'username' => $username]);
?>


