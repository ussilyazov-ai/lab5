-- SQL-скрипт для XAMPP/MySQL (phpMyAdmin)
-- Импортируйте этот файл, предварительно выбрав БД `bakery` в phpMyAdmin.
-- Если БД нет — создайте её вручную (Создать БД: bakery, utf8mb4_unicode_ci), затем импортируйте этот файл в выбранную БД.

-- Таблица пользователей (администраторы)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(64) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','customer') NOT NULL DEFAULT 'admin',
  `email` VARCHAR(150) NULL,
  `phone` VARCHAR(32) NULL,
  `full_name` VARCHAR(150) NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица товаров
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `image` VARCHAR(255) NULL,
  `category` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_products_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица акций/новостей
CREATE TABLE IF NOT EXISTS `promotions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NULL,
  `image` VARCHAR(255) NULL,
  `start_date` DATE NULL,
  `end_date` DATE NULL,
  `category` VARCHAR(100) NULL,
  `discount_percent` DECIMAL(5,2) DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_promotions_dates` (`start_date`, `end_date`),
  INDEX `idx_promotions_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблица заказов
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `customer_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(32) NOT NULL,
  `address` VARCHAR(255) NULL,
  `total_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('new','processing','done','cancelled') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_orders_status` (`status`),
  INDEX `idx_orders_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Позиции заказа (многие-ко-многим: заказ - товары)
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT,
  INDEX `idx_order_items_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Обновление существующей таблицы promotions (если уже создана)
ALTER TABLE `promotions` 
ADD COLUMN IF NOT EXISTS `category` VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS `discount_percent` DECIMAL(5,2) DEFAULT 0.00;

-- Добавление индекса для категории (если не существует)
ALTER TABLE `promotions` 
ADD INDEX IF NOT EXISTS `idx_promotions_category` (`category`);

-- Начальные данные
INSERT INTO `users` (`username`, `password`, `role`) VALUES
  -- Пароль: Admin1234 (пример, заменить через админку)
  ('admin', '$2y$10$4TrjYk1vQeGqC5g7z2Qb5u9g3eQ4r1oO3rC1o9m2k6f0N2oOeGk7a', 'admin');

INSERT INTO `products` (`name`, `description`, `price`, `image`, `category`) VALUES
  ('Багет классический', 'Хрустящая корочка, мягкий мякиш.', 89.00, 'uploads/products/baguette.jpg', 'Хлеб'),
  ('Круассан сливочный', 'Слоёное тесто, сливочное масло.', 129.00, 'uploads/products/croissant.jpg', 'Выпечка'),
  ('Чизкейк Нью-Йорк', 'Классический кремовый чизкейк.', 259.00, 'uploads/products/cheesecake.jpg', 'Десерты');

INSERT INTO `promotions` (`title`, `description`, `image`, `start_date`, `end_date`, `category`, `discount_percent`) VALUES
  ('-15% на хлеб', 'Скидка на все виды хлеба до конца месяца', 'uploads/promotions/bread-sale.jpg', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Хлеб', 15.00),
  ('-20% на десерты', 'Сладкие скидки на все десерты', 'uploads/promotions/dessert-sale.jpg', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'Десерты', 20.00);

-- Представление для актуальных акций
CREATE OR REPLACE VIEW `active_promotions` AS
SELECT * FROM `promotions`
WHERE (start_date IS NULL OR start_date <= CURDATE())
  AND (end_date IS NULL OR end_date >= CURDATE());


