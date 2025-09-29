# Пекарня — установка (XAMPP)

## Требования
- XAMPP (Apache + MySQL), PHP 8+
- Windows (htdocs: C:\\xampp\\htdocs)

## Установка
1. Скопируйте папку проекта `Pekarnya` в `C:\\xampp\\htdocs\\Pekarnya`.
2. Запустите Apache и MySQL в XAMPP Control Panel.
3. Откройте `http://localhost/phpmyadmin` и импортируйте файл `db/bakery.sql` (он создаст БД `bakery`).
4. Проверьте настройки в `backend/includes/config.php` (по умолчанию: `localhost`, `root`, пароль пустой).
5. Перейдите на фронтенд: `http://localhost/Pekarnya/frontend/index.html`.
6. Админ-панель: `http://localhost/Pekarnya/backend/admin/login.php` (логин: `admin`, пароль: `Admin1234`).

## Структура
- `/frontend` — HTML/CSS/JS (адаптивный интерфейс, корзина, заказ)
- `/backend` — PHP API и админка (CRUD товаров/акций, заказы)
- `/db/bakery.sql` — схема БД и тестовые данные

## Примечания
- Изображения хранятся в `backend/uploads/...` и ссылками в БД.
- В локале `mail()` обычно выключен; для подтверждения по email настройте SMTP (например, через PHPMailer) при необходимости.
- Изображения оптимизируйте (WebP/JPEG, 70–80%).

## Локальные пути
- Товары API: `/backend/api/products.php`
- Акции API: `/backend/api/promotions.php`
- Заказ API (POST JSON): `/backend/api/order.php`

## Второй язык (в перспективе)
- Вынесите текстовые строки в JSON (`/frontend/assets/i18n/ru.json`, `en.json`) и подгружайте в `app.js`.

