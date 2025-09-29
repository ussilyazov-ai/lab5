<?php
require_once __DIR__ . '/../includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    if ($username !== '' && $password !== '' && attempt_login($username, $password)) {
        header('Location: ' . BASE_URL . '/backend/admin/dashboard.php');
        exit;
    } else {
        $error = 'Неверный логин или пароль';
    }
}
?>
<!DOCTYPE html>
<html lang="ru"><head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Вход в админ-панель</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/frontend/assets/css/styles.css">
</head>
<body>
  <main class="container" style="max-width:420px">
    <h1 class="section-title">Вход</h1>
    <?php if ($error): ?><div class="pill" style="background:#fee2e2;color:#b91c1c"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post">
      <label>Логин</label>
      <input name="username" required>
      <label>Пароль</label>
      <input type="password" name="password" required>
      <button class="btn" type="submit">Войти</button>
    </form>
  </main>
</body></html>

