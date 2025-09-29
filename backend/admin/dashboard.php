<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
?>
<!DOCTYPE html>
<html lang="ru"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Админ-панель</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/frontend/assets/css/styles.css">
</head>
<body>
  <header class="site-header">
    <nav class="nav">
      <div class="logo">Админ · Пекарня</div>
      <div class="nav-links">
        <a href="<?= BASE_URL ?>/backend/admin/products.php">Товары</a>
        <a href="<?= BASE_URL ?>/backend/admin/promotions.php">Акции</a>
        <a href="<?= BASE_URL ?>/backend/admin/orders.php">Заказы</a>
        <a href="<?= BASE_URL ?>/backend/admin/logout.php">Выход (<?= htmlspecialchars($_SESSION['username'] ?? '') ?>)</a>
      </div>
    </nav>
  </header>
  <main class="container">
    <h1 class="section-title">Добро пожаловать</h1>
    <p>Выберите раздел админ-панели.</p>
  </main>
</body></html>

