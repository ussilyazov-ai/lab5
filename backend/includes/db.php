<?php
require_once __DIR__ . '/config.php';

function get_db_connection(): mysqli {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($mysqli->connect_errno) {
        http_response_code(500);
        die('Database connection failed');
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

function fetch_all_assoc(mysqli_stmt $stmt): array {
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

?>

