<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../includes/db.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Некорректный JSON']);
    exit;
}

$name = trim($input['customer_name'] ?? '');
$email = trim($input['email'] ?? '');
$phone = trim($input['phone'] ?? '');
$address = trim($input['address'] ?? '');
$items = $input['items'] ?? [];

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[+0-9 ()-]{6,}$/u', $phone) || !is_array($items) || count($items) === 0) {
    echo json_encode(['success' => false, 'message' => 'Проверьте корректность данных']);
    exit;
}

$db = get_db_connection();
$db->begin_transaction();
try {
    // Рассчитать сумму из базы для защиты от манипуляций
    $total = 0.0;
    $lineItems = [];
    foreach ($items as $row) {
        $productId = (int)($row['product_id'] ?? 0);
        $qty = max(1, (int)($row['quantity'] ?? 1));
        $stmt = $db->prepare('SELECT price FROM products WHERE id = ?');
        $stmt->bind_param('i', $productId);
        $stmt->execute();
        $res = $stmt->get_result();
        $prod = $res ? $res->fetch_assoc() : null;
        if (!$prod) { throw new Exception('Товар не найден'); }
        $unit = (float)$prod['price'];
        $total += $unit * $qty;
        $lineItems[] = [$productId, $qty, $unit];
    }

    $userId = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
    if ($userId) {
        $stmt = $db->prepare('INSERT INTO orders (user_id, customer_name, email, phone, address, total_price, status) VALUES (?, ?, ?, ?, ?, ?, "new")');
        $stmt->bind_param('issssd', $userId, $name, $email, $phone, $address, $total);
    } else {
        $stmt = $db->prepare('INSERT INTO orders (customer_name, email, phone, address, total_price, status) VALUES (?, ?, ?, ?, ?, "new")');
        $stmt->bind_param('ssssd', $name, $email, $phone, $address, $total);
    }
    $stmt->execute();
    $orderId = $stmt->insert_id;

    $stmtItem = $db->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?,?,?,?)');
    foreach ($lineItems as [$pid, $q, $u]) {
        $stmtItem->bind_param('iiid', $orderId, $pid, $q, $u);
        $stmtItem->execute();
    }

    $db->commit();

    // Уведомление по email (заглушка; в XAMPP mail() может быть не настроен)
    // mail($email, 'Подтверждение заказа', 'Спасибо за заказ №' . $orderId, 'From: ' . MAIL_FROM);

    echo json_encode(['success' => true, 'order_id' => $orderId, 'total' => $total], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    $db->rollback();
    http_response_code(400);
    error_log('Order error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Не удалось оформить заказ', 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
?>

