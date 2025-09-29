<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/db.php';

$db = get_db_connection();

// Создание/обновление/удаление
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
if (isset($_POST['delete'])) {
    $id = (int)$_POST['delete'];
    // Сначала удаляем связанные записи из order_items
    $stmt = $db->prepare('DELETE FROM order_items WHERE product_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    // Теперь удаляем товар
    $stmt = $db->prepare('DELETE FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: products.php'); exit;
}
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? '');
    $imagePath = $_POST['image_old'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $fname = time() . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $_FILES['image']['name']);
        $dest = __DIR__ . '/../uploads/products/' . $fname;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
            $imagePath = 'backend/uploads/products/' . $fname;
        }
    }
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE products SET name=?, description=?, price=?, image=?, category=? WHERE id=?');
        $stmt->bind_param('ssdssi', $name, $description, $price, $imagePath, $category, $id);
    } else {
        $stmt = $db->prepare('INSERT INTO products (name, description, price, image, category) VALUES (?,?,?,?,?)');
        $stmt->bind_param('ssdss', $name, $description, $price, $imagePath, $category);
    }
    $stmt->execute();
    header('Location: products.php'); exit;
}

// Редактируемая запись
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit = null;
if ($editId) {
    $stmt = $db->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

// Список
$items = $db->query('SELECT * FROM products ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Товары — Админ</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/frontend/assets/css/styles.css">
</head>
<body>
  <header class="site-header">
    <nav class="nav">
      <div class="logo">Админ · Товары</div>
      <div class="nav-links">
        <a href="<?= BASE_URL ?>/backend/admin/dashboard.php">Главная</a>
        <a href="<?= BASE_URL ?>/backend/admin/promotions.php">Акции</a>
        <a href="<?= BASE_URL ?>/backend/admin/orders.php">Заказы</a>
        <a href="<?= BASE_URL ?>/backend/admin/logout.php">Выход</a>
      </div>
    </nav>
  </header>
  <main class="container">
    <h1 class="section-title">Товары</h1>
    <div class="grid cols-2">
      <section>
        <h3><?= $edit ? 'Редактировать' : 'Добавить' ?> товар</h3>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? 0) ?>">
          <input type="hidden" name="image_old" value="<?= htmlspecialchars($edit['image'] ?? '') ?>">
          <label>Название</label>
          <input name="name" required value="<?= htmlspecialchars($edit['name'] ?? '') ?>">
          <label>Описание</label>
          <textarea name="description" rows="4"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
          <label>Цена</label>
          <input type="number" step="0.01" name="price" required value="<?= htmlspecialchars($edit['price'] ?? '') ?>">
          <label>Категория</label>
          <input name="category" value="<?= htmlspecialchars($edit['category'] ?? '') ?>">
          <label>Изображение</label>
          <input type="file" name="image" accept="image/*">
          <?php if (!empty($edit['image'])): ?><img src="/<?= htmlspecialchars($edit['image']) ?>" alt="prev" style="width:120px;border-radius:8px"><?php endif; ?>
          <button class="btn" type="submit">Сохранить</button>
        </form>
      </section>
      <section>
        <h3>Список товаров</h3>
        <table>
          <thead><tr><th>ID</th><th>Название</th><th>Цена</th><th>Действия</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= $it['id'] ?></td>
                <td><?= htmlspecialchars($it['name']) ?></td>
                <td><?= number_format($it['price'], 2, '.', ' ') ?> ₽</td>
                <td>
                  <a class="btn subtle" href="?edit=<?= $it['id'] ?>">Редактировать</a>
                  <form method="post" style="display:inline" onsubmit="return confirm('Удалить товар?');">
                    <input type="hidden" name="delete" value="<?= $it['id'] ?>">
                    <button class="btn" type="submit">Удалить</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    </div>
  </main>
</body></html>

