<?php
require_once __DIR__ . '/db.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /backend/admin/login.php');
        exit;
    }
}

function attempt_login(string $username, string $password): bool {
    $db = get_db_connection();
    $stmt = $db->prepare('SELECT id, password FROM users WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    if (!$row) return false;
    if (!password_verify($password, $row['password'])) return false;
    $_SESSION['user_id'] = (int)$row['id'];
    $_SESSION['username'] = $username;
    session_regenerate_id(true);
    return true;
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function validate_admin_password_policy(string $password): bool {
    // Минимум 8 символов, латиница + цифры
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Za-z]/', $password)) return false;
    if (!preg_match('/\d/', $password)) return false;
    return true;
}
?>

