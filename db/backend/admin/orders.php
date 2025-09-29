<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/db.php';
$db = get_db_connection();

// Обновление статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'new';
    $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->bind_param('si', $status, $id);
    $stmt->execute();
    header('Location: orders.php'); exit;
}

// Список заказов
$orders = $db->query('SELECT * FROM orders ORDER BY created_at DESC')->fetch_all(MYSQLI_ASSOC);

// Загрузка позиций по заказам
$itemsByOrder = [];
if ($orders) {
    $ids = implode(',', array_map('intval', array_column($orders, 'id')));
    $res = $db->query("SELECT oi.order_id, oi.quantity, oi.unit_price, p.name FROM order_items oi JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ids)");
    while ($row = $res->fetch_assoc()) { $itemsByOrder[$row['order_id']][] = $row; }
}
?>
<!DOCTYPE html>
<html lang="ru"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Заказы — Админ</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/frontend/assets/css/styles.css">
</head>
<body>
  <header class="site-header">
    <nav class="nav">
      <div class="logo">Админ · Заказы</div>
      <div class="nav-links">
        <a href="<?= BASE_URL ?>/backend/admin/dashboard.php">Главная</a>
        <a href="<?= BASE_URL ?>/backend/admin/products.php">Товары</a>
        <a href="<?= BASE_URL ?>/backend/admin/promotions.php">Акции</a>
        <a href="<?= BASE_URL ?>/backend/admin/logout.php">Выход</a>
      </div>
    </nav>
  </header>
  <main class="container">
    <h1 class="section-title">Заказы</h1>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Клиент</th>
          <th>Контакты</th>
          <th>Сумма</th>
          <th>Статус</th>
          <th>Создан</th>
          <th>Позиции</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['customer_name']) ?></td>
            <td>
              <div><?= htmlspecialchars($o['email']) ?></div>
              <div><?= htmlspecialchars($o['phone']) ?></div>
              <?php if (!empty($o['address'])): ?><div class="muted">Адрес: <?= htmlspecialchars($o['address']) ?></div><?php endif; ?>
            </td>
            <td><?= number_format($o['total_price'], 2, '.', ' ') ?> ₽</td>
            <td><?= htmlspecialchars($o['status']) ?></td>
            <td><?= htmlspecialchars($o['created_at']) ?></td>
            <td>
              <?php foreach ($itemsByOrder[$o['id']] ?? [] as $it): ?>
                <div><?= htmlspecialchars($it['name']) ?> × <?= (int)$it['quantity'] ?> — <?= number_format($it['unit_price'], 2, '.', ' ') ?> ₽</div>
              <?php endforeach; ?>
            </td>
            <td>
              <form method="post" class="row">
                <input type="hidden" name="id" value="<?= $o['id'] ?>">
                <select name="status">
                  <?php foreach (['new','processing','done','cancelled'] as $st): ?>
                    <option value="<?= $st ?>" <?= $o['status']===$st?'selected':'' ?>><?= $st ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn" type="submit">Сохранить</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </main>
</body></html>

