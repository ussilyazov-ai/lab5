<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$db = get_db_connection();

$new = 'Admin1234'; // при необходимости измените здесь перед запуском
if (!validate_admin_password_policy($new)) {
    die('Пароль не соответствует политике (мин. 8 символов, латиница + цифры).');
}

$hash = password_hash($new, PASSWORD_BCRYPT);
$stmt = $db->prepare('UPDATE users SET password = ? WHERE username = ?');
$user = 'admin';
$stmt->bind_param('ss', $hash, $user);
$stmt->execute();

echo 'Пароль обновлён. Логин: admin, Пароль: ' . htmlspecialchars($new) . '<br>';
echo '<a href="/backend/admin/login.php">Перейти к входу</a>';
?>


