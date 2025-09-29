<?php
// Конфигурация подключения к БД (XAMPP: localhost, root, без пароля)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bakery');

// Базовый путь (корень проекта внутри htdocs): отредактируйте при необходимости
if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(__DIR__ . '/..'));
}
// Базовый URL проекта относительно корня веб-сервера (если проект в htdocs\Pekarnya → '/Pekarnya')
if (!defined('BASE_URL')) {
    define('BASE_URL', '/Pekarnya');
}

// Настройки сессии (безопасность)
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');
session_name('bakery_admin');
session_start();

// Отладка: показывать ошибки (включите на локали, выключите на проде)
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Настройки email (заглушка; интеграцию SMTP можно добавить позже)
define('MAIL_FROM', 'no-reply@localhost');
define('MAIL_FROM_NAME', 'Пекарня');
?>

