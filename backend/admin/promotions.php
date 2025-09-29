<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/db.php';

$db = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete'])) {
        $id = (int)$_POST['delete'];
        $stmt = $db->prepare('DELETE FROM promotions WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        header('Location: promotions.php'); exit;
    }
    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $discount_percent = (float)($_POST['discount_percent'] ?? 0);
    $start_date = $_POST['start_date'] ?: null;
    $end_date = $_POST['end_date'] ?: null;
    $imagePath = $_POST['image_old'] ?? '';
    if (!empty($_FILES['image']['name'])) {
        $fname = time() . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $_FILES['image']['name']);
        $dest = __DIR__ . '/../uploads/promotions/' . $fname;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
            $imagePath = 'backend/uploads/promotions/' . $fname;
        }
    }
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE promotions SET title=?, description=?, category=?, discount_percent=?, image=?, start_date=?, end_date=? WHERE id=?');
        $stmt->bind_param('sssdsssi', $title, $description, $category, $discount_percent, $imagePath, $start_date, $end_date, $id);
    } else {
        $stmt = $db->prepare('INSERT INTO promotions (title, description, category, discount_percent, image, start_date, end_date) VALUES (?,?,?,?,?,?,?)');
        $stmt->bind_param('sssdsss', $title, $description, $category, $discount_percent, $imagePath, $start_date, $end_date);
    }
    $stmt->execute();
    header('Location: promotions.php'); exit;
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit = null;
if ($editId) {
    $stmt = $db->prepare('SELECT * FROM promotions WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}
$items = $db->query('SELECT * FROM promotions ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Акции — Админ</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/frontend/assets/css/styles.css">
</head>
<body>
  <header class="site-header">
    <nav class="nav">
      <div class="logo">Админ · Акции</div>
      <div class="nav-links">
        <a href="<?= BASE_URL ?>/backend/admin/dashboard.php">Главная</a>
        <a href="<?= BASE_URL ?>/backend/admin/products.php">Товары</a>
        <a href="<?= BASE_URL ?>/backend/admin/orders.php">Заказы</a>
        <a href="<?= BASE_URL ?>/backend/admin/logout.php">Выход</a>
      </div>
    </nav>
  </header>
  <main class="container">
    <h1 class="section-title">Акции и новости</h1>
    <div class="grid cols-2">
      <section>
        <h3><?= $edit ? 'Редактировать' : 'Добавить' ?> акцию</h3>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?= htmlspecialchars($edit['id'] ?? 0) ?>">
          <input type="hidden" name="image_old" value="<?= htmlspecialchars($edit['image'] ?? '') ?>">
          <label>Заголовок</label>
          <input name="title" required value="<?= htmlspecialchars($edit['title'] ?? '') ?>">
          <label>Описание</label>
          <textarea name="description" rows="4"><?= htmlspecialchars($edit['description'] ?? '') ?></textarea>
          <label>Период</label>
          <div class="row">
            <input type="date" name="start_date" value="<?= htmlspecialchars($edit['start_date'] ?? '') ?>">
            <input type="date" name="end_date" value="<?= htmlspecialchars($edit['end_date'] ?? '') ?>">
          </div>
          <label>Категория товаров</label>
          <select name="category">
            <option value="">Без категории</option>
            <option value="Хлеб" <?= ($edit['category'] ?? '') === 'Хлеб' ? 'selected' : '' ?>>Хлеб</option>
            <option value="Выпечка" <?= ($edit['category'] ?? '') === 'Выпечка' ? 'selected' : '' ?>>Выпечка</option>
            <option value="Десерты" <?= ($edit['category'] ?? '') === 'Десерты' ? 'selected' : '' ?>>Десерты</option>
            <option value="Напитки" <?= ($edit['category'] ?? '') === 'Напитки' ? 'selected' : '' ?>>Напитки</option>
          </select>
          <label>Скидка (%)</label>
          <input type="number" name="discount_percent" value="<?= $edit['discount_percent'] ?? '0' ?>" min="0" max="100" step="0.01">
          <label>Изображение</label>
          <input type="file" name="image" accept="image/*">
          <?php if (!empty($edit['image'])): ?><img src="/<?= htmlspecialchars($edit['image']) ?>" alt="prev" style="width:120px;border-radius:8px"><?php endif; ?>
          <button class="btn" type="submit">Сохранить</button>
        </form>
      </section>
      <section>
        <h3>Список акций</h3>
        <table>
          <thead><tr><th>ID</th><th>Заголовок</th><th>Категория</th><th>Скидка</th><th>Период</th><th>Действия</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= $it['id'] ?></td>
                <td><?= htmlspecialchars($it['title']) ?></td>
                <td><?= htmlspecialchars($it['category'] ?? '—') ?></td>
                <td><?= $it['discount_percent'] ? $it['discount_percent'] . '%' : '—' ?></td>
                <td><?= htmlspecialchars(($it['start_date'] ?? '') . ' — ' . ($it['end_date'] ?? '')) ?></td>
                <td>
                  <a class="btn subtle" href="?edit=<?= $it['id'] ?>">Редактировать</a>
                  <form method="post" style="display:inline" onsubmit="return confirm('Удалить акцию?');">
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

