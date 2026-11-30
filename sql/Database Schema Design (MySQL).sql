DROP DATABASE IF EXISTS `smart_retail`;
CREATE DATABASE `smart_retail`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `smart_retail`;

CREATE TABLE `customers` (
  `customer_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` CHAR(60) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `phone` VARCHAR(20),
  `address` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sku` VARCHAR(50) DEFAULT NULL,
  `name` VARCHAR(150) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `stock_qty` INT NOT NULL DEFAULT 0,
  `image_url` VARCHAR(255) NOT NULL DEFAULT '',
  `category_id` INT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `order_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('pending','paid','shipped','cancelled') NOT NULL DEFAULT 'pending',
  `total` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `shipping_address` TEXT,
  PRIMARY KEY (`order_id`),
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `order_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`order_id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `customers` AUTO_INCREMENT = 1;
ALTER TABLE `categories` AUTO_INCREMENT = 1;
ALTER TABLE `products` AUTO_INCREMENT = 1;
ALTER TABLE `orders` AUTO_INCREMENT = 1;
ALTER TABLE `order_items` AUTO_INCREMENT = 1;

INSERT INTO `categories` (`name`) VALUES
  ('Clothing'),
  ('Accessories'),
  ('Footwear'),
  ('Bags'),
  ('Electronics');

INSERT INTO `products` (`sku`,`name`,`price`,`stock_qty`,`image_url`,`category_id`) VALUES
  ('SKU-001','Red T-Shirt', 19.99, 15, 'https://tearbird.com/wp-content/uploads/2023/10/RED.png', 1),
  ('SKU-002','Blue Jeans', 49.99, 10, 'https://img.freepik.com/premium-photo/blue-jeans-isolated-white_196038-19020.jpg?w=2000', 1),
  ('SKU-003','Leather Wallet', 29.99, 12, 'https://wallpapers.com/images/hd/leather-wallets-stacked-hq6xo9yj4rcap0wg.png', 2),
  ('SKU-004','Sneakers', 89.99, 8, 'https://footwearnews.com/wp-content/uploads/2023/03/sneakers-2023.jpg', 3),
  ('SKU-005','Baseball Cap', 9.99, 20, 'https://cdn11.bigcommerce.com/s-v99b1mh/images/stencil/1280x1280/products/3132/9195/mlb350h_p2305_m_p2305_z360__38437.1698688079.jpg?c=2', 2),
  ('SKU-006','Sunglasses', 39.99, 25, 'https://cdn.pixabay.com/photo/2016/11/29/03/53/sunglasses-1866576_960_720.jpg', 2),
  ('SKU-007','Backpack', 59.99, 5, 'https://i.pinimg.com/originals/80/b2/ff/80b2ffe9d6f373d2cec371ce57c75a80.jpg', 4),
  ('SKU-008','Bluetooth Speaker', 99.99, 7, 'https://robots.net/wp-content/uploads/2023/08/what-are-bluetooth-speakers-1691315804.jpg', 5);

SELECT id, name, price, stock_qty FROM products;
