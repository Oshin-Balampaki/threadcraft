-- =====================================================================
-- ThreadCraft - Sustainable Fashion Marketplace (fictitious business)
-- EC3352 Dynamic Web Programming - Assessment 2: Database Interaction
-- Student : Oshin Balampaki (00022129)
-- Engine  : MySQL / MariaDB (tested on MariaDB 10.11, XAMPP-compatible)
-- Import  : phpMyAdmin > Import, or:  mysql -u root < threadcraft.sql
-- Demo logins (all passwords: Password@123)
--   admin@threadcraft.test    (admin)
--   vendor1@threadcraft.test  (vendor)   vendor2@..., vendor3@...
--   customer1@threadcraft.test (customer) customer2@..., customer3@...
-- =====================================================================

SET time_zone = '+05:45';              -- Nepal time so seed dates match the PHP app
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. CREATE DATABASE
-- ---------------------------------------------------------------------
DROP DATABASE IF EXISTS threadcraft;
CREATE DATABASE threadcraft CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE threadcraft;

-- ---------------------------------------------------------------------
-- 2. CREATE TABLES (7 tables, Third Normal Form)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    user_id       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    email         VARCHAR(190)  NOT NULL,
    password_hash VARCHAR(255)  NOT NULL,
    full_name     VARCHAR(120)  NOT NULL,
    phone         VARCHAR(20)   NULL,
    role          ENUM('customer','vendor','admin') NOT NULL DEFAULT 'customer',
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE vendors (
    vendor_id     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED  NOT NULL,
    business_name VARCHAR(150)  NOT NULL,
    business_type VARCHAR(60)   NOT NULL,
    address       VARCHAR(255)  NOT NULL,
    status        ENUM('active','suspended') NOT NULL DEFAULT 'active',
    PRIMARY KEY (vendor_id),
    UNIQUE KEY uq_vendors_user (user_id),
    CONSTRAINT fk_vendors_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
    category_id   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name          VARCHAR(60)   NOT NULL,
    slug          VARCHAR(60)   NOT NULL,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE products (
    product_id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    vendor_id     INT UNSIGNED  NOT NULL,
    category_id   INT UNSIGNED  NOT NULL,
    title         VARCHAR(120)  NOT NULL,
    description   TEXT          NOT NULL,
    price         DECIMAL(10,2) NOT NULL,
    stock         INT UNSIGNED  NOT NULL DEFAULT 0,
    image_url     VARCHAR(255)  NOT NULL DEFAULT 'assets/img/placeholder.svg',
    status        ENUM('active','inactive','deleted') NOT NULL DEFAULT 'active',
    views         INT UNSIGNED  NOT NULL DEFAULT 0,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id),
    KEY idx_products_status (status),
    KEY idx_products_category (category_id),
    CONSTRAINT fk_products_vendor   FOREIGN KEY (vendor_id)
        REFERENCES vendors (vendor_id) ON DELETE CASCADE,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id)
        REFERENCES categories (category_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE orders (
    order_id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED  NOT NULL,
    vendor_id        INT UNSIGNED  NOT NULL,
    total_amount     DECIMAL(10,2) NOT NULL,
    delivery_method  ENUM('delivery','collection') NOT NULL DEFAULT 'delivery',
    delivery_address VARCHAR(255)  NULL,
    status           ENUM('pending','accepted','discarded','ready','shipped','delivered')
                     NOT NULL DEFAULT 'pending',
    payment_method   ENUM('cod')   NOT NULL DEFAULT 'cod',
    created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (order_id),
    KEY idx_orders_status (status),
    KEY idx_orders_created (created_at),
    CONSTRAINT fk_orders_user   FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_orders_vendor FOREIGN KEY (vendor_id)
        REFERENCES vendors (vendor_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE order_items (
    order_item_id INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_id      INT UNSIGNED  NOT NULL,
    product_id    INT UNSIGNED  NOT NULL,
    quantity      INT UNSIGNED  NOT NULL,
    unit_price    DECIMAL(10,2) NOT NULL,
    subtotal      DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_item_id),
    KEY idx_items_order (order_id),
    KEY idx_items_product (product_id),
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)
        REFERENCES orders (order_id) ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id)
        REFERENCES products (product_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE reviews (
    review_id   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    product_id  INT UNSIGNED  NOT NULL,
    user_id     INT UNSIGNED  NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    comment     VARCHAR(500)  NOT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (review_id),
    UNIQUE KEY uq_reviews_product_user (product_id, user_id),
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id)
        REFERENCES products (product_id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user    FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. ALTER TABLE statements (refinements applied after first design)
-- ---------------------------------------------------------------------
-- 3a. Track the last login time (written by the PHP login script)
ALTER TABLE users
    ADD COLUMN last_login DATETIME NULL AFTER created_at;

-- 3b. Business-rule constraints on money, stock and ratings
ALTER TABLE products
    ADD CONSTRAINT chk_products_price CHECK (price >= 0),
    ADD CONSTRAINT chk_products_stock CHECK (stock >= 0);
ALTER TABLE reviews
    ADD CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5);

-- 3c. Composite index to speed up vendor date-range reports
ALTER TABLE orders
    ADD INDEX idx_orders_vendor_created (vendor_id, created_at);

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 4. SEED DATA (INSERT)
-- ---------------------------------------------------------------------
INSERT INTO users (user_id, email, password_hash, full_name, phone, role) VALUES
 (1, 'admin@threadcraft.test',     '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'ThreadCraft Admin',  '9800000001', 'admin'),
 (2, 'vendor1@threadcraft.test',   '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'Maya Shrestha',      '9800000002', 'vendor'),
 (3, 'vendor2@threadcraft.test',   '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'Bikash Maharjan',    '9800000003', 'vendor'),
 (4, 'vendor3@threadcraft.test',   '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'Anita Tamang',       '9800000004', 'vendor'),
 (5, 'customer1@threadcraft.test', '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'Aarav Sharma',       '9811111111', 'customer'),
 (6, 'customer2@threadcraft.test', '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'Sita Gurung',        '9822222222', 'customer'),
 (7, 'customer3@threadcraft.test', '$2y$10$p4.G0MrthTZvutZg.4oLYuUdLhcauqyXL/RUSf1Ao29UUta/.MDei', 'Rohan Thapa',        '9833333333', 'customer');

INSERT INTO vendors (vendor_id, user_id, business_name, business_type, address) VALUES
 (1, 2, 'Himalayan Weaves Studio', 'Artisan Cooperative', 'Patan Dhoka, Lalitpur'),
 (2, 3, 'Newa Threads',            'Tailor',              'Bhaktapur Durbar Square'),
 (3, 4, 'Kathmandu Soles',         'Footwear Maker',      'Thamel, Kathmandu');

INSERT INTO categories (category_id, name, slug) VALUES
 (1, 'Men', 'men'), (2, 'Women', 'women'), (3, 'Kids', 'kids'),
 (4, 'Accessories', 'accessories'), (5, 'Footwear', 'footwear');

INSERT INTO products (product_id, vendor_id, category_id, title, description, price, stock, image_url, views, created_at) VALUES
 (1, 1, 2, 'Handloom Dhaka Saree',  'Traditional Nepali Dhaka saree, hand-woven in maroon cotton with a gold border. Made by a women-led weaving cooperative.', 3500.00, 12, 'assets/img/p1.svg', 148, DATE_SUB(NOW(), INTERVAL 40 DAY)),
 (2, 1, 4, 'Dhaka Topi',            'Classic Nepali cap in hand-woven Dhaka fabric. Lightweight, breathable and made to last.', 650.00, 30, 'assets/img/p2.svg', 61, DATE_SUB(NOW(), INTERVAL 38 DAY)),
 (3, 1, 4, 'Woolen Shawl',          'Warm shawl in locally spun sheep wool, naturally dyed with plant colours.', 2200.00, 15, 'assets/img/p3.svg', 96, DATE_SUB(NOW(), INTERVAL 30 DAY)),
 (4, 1, 2, 'Cotton Kurti',          'Everyday kurti in soft organic cotton with hand block-print detail.', 1200.00, 25, 'assets/img/p4.svg', 112, DATE_SUB(NOW(), INTERVAL 25 DAY)),
 (5, 1, 2, 'Embroidered Dupatta',   'Chiffon-blend dupatta with hand embroidery by village artisans.', 2500.00, 10, 'assets/img/p5.svg', 54, DATE_SUB(NOW(), INTERVAL 6 DAY)),
 (6, 2, 1, 'Classic Hemp Kurta',    'Breathable hemp kurta, stitched in Bhaktapur. Hemp grows with very little water.', 1500.00, 20, 'assets/img/p6.svg', 133, DATE_SUB(NOW(), INTERVAL 36 DAY)),
 (7, 2, 1, 'Linen Shirt',           'Relaxed-fit linen shirt with shell buttons. Gets softer with every wash.', 1000.00, 28, 'assets/img/p7.svg', 87, DATE_SUB(NOW(), INTERVAL 33 DAY)),
 (8, 2, 3, 'Kids Cotton T-Shirt',   'Soft organic cotton tee for kids, dyed without harsh chemicals.', 600.00, 40, 'assets/img/p8.svg', 72, DATE_SUB(NOW(), INTERVAL 28 DAY)),
 (9, 2, 3, 'Kids Woolen Sweater',   'Hand-knitted sweater for cold Himalayan mornings.', 1400.00, 14, 'assets/img/p9.svg', 49, DATE_SUB(NOW(), INTERVAL 20 DAY)),
 (10, 2, 4, 'Upcycled Tote Bag',    'Sturdy tote sewn from leftover fabric offcuts, so every bag is one of a kind.', 900.00, 35, 'assets/img/p10.svg', 118, DATE_SUB(NOW(), INTERVAL 15 DAY)),
 (11, 3, 5, 'Leather Sandals',      'Vegetable-tanned leather sandals, hand-stitched with a cushioned insole.', 1800.00, 18, 'assets/img/p11.svg', 142, DATE_SUB(NOW(), INTERVAL 37 DAY)),
 (12, 3, 5, 'Felt Slippers',        'Warm felted-wool slippers made by a Kathmandu women''s collective.', 750.00, 32, 'assets/img/p12.svg', 66, DATE_SUB(NOW(), INTERVAL 22 DAY)),
 (13, 3, 5, 'Recycled Rubber Sneakers', 'Everyday sneakers with soles made from recycled tyre rubber.', 2900.00, 9, 'assets/img/p13.svg', 105, DATE_SUB(NOW(), INTERVAL 18 DAY)),
 (14, 3, 4, 'Hemp Canvas Belt',     'Durable hemp canvas belt with a brass buckle.', 550.00, 45, 'assets/img/p14.svg', 38, DATE_SUB(NOW(), INTERVAL 12 DAY)),
 (15, 3, 4, 'Lokta Paper Wallet',   'Slim wallet made from handmade Lokta paper, water-resistant and light.', 700.00, 26, 'assets/img/p15.svg', 44, DATE_SUB(NOW(), INTERVAL 8 DAY)),
 (16, 2, 1, 'Wool Cap',             'Hand-knitted wool cap for winter treks.', 800.00, 22, 'assets/img/p16.svg', 29, DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO orders (order_id, user_id, vendor_id, total_amount, delivery_method, delivery_address, status, created_at) VALUES
 (1,  5, 1, 4700.00, 'delivery',   'Baneshwor, Kathmandu',      'delivered', DATE_SUB(NOW(), INTERVAL 35 DAY)),
 (2,  5, 2, 3500.00, 'delivery',   'Baneshwor, Kathmandu',      'delivered', DATE_SUB(NOW(), INTERVAL 20 DAY)),
 (3,  6, 3, 1800.00, 'collection', NULL,                        'delivered', DATE_SUB(NOW(), INTERVAL 12 DAY)),
 (4,  6, 1, 2850.00, 'delivery',   'Tinkune, Kathmandu',        'delivered', DATE_SUB(NOW(), INTERVAL 9 DAY)),
 (5,  7, 2, 2600.00, 'delivery',   'Kupondole, Lalitpur',       'shipped',   DATE_SUB(NOW(), INTERVAL 5 DAY)),
 (6,  7, 3, 3450.00, 'delivery',   'Kupondole, Lalitpur',       'ready',     DATE_SUB(NOW(), INTERVAL 4 DAY)),
 (7,  5, 1, 2500.00, 'delivery',   'Baneshwor, Kathmandu',      'accepted',  DATE_SUB(NOW(), INTERVAL 3 DAY)),
 (8,  6, 2, 1800.00, 'collection', NULL,                        'delivered', DATE_SUB(NOW(), INTERVAL 2 DAY)),
 (9,  7, 1, 2400.00, 'delivery',   'Kupondole, Lalitpur',       'pending',   DATE_SUB(NOW(), INTERVAL 1 DAY)),
 (10, 5, 3, 1450.00, 'collection', NULL,                        'pending',   DATE_SUB(NOW(), INTERVAL 2 HOUR)),
 (11, 6, 1, 3500.00, 'delivery',   'Tinkune, Kathmandu',        'discarded', DATE_SUB(NOW(), INTERVAL 6 DAY)),
 (12, 5, 2, 1800.00, 'delivery',   'Baneshwor, Kathmandu',      'accepted',  DATE_SUB(NOW(), INTERVAL 1 HOUR));

INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES
 (1, 1, 1, 3500.00, 3500.00), (1, 4, 1, 1200.00, 1200.00),
 (2, 6, 1, 1500.00, 1500.00), (2, 7, 2, 1000.00, 2000.00),
 (3, 11, 1, 1800.00, 1800.00),
 (4, 3, 1, 2200.00, 2200.00), (4, 2, 1, 650.00, 650.00),
 (5, 8, 2, 600.00, 1200.00),  (5, 9, 1, 1400.00, 1400.00),
 (6, 13, 1, 2900.00, 2900.00),(6, 14, 1, 550.00, 550.00),
 (7, 5, 1, 2500.00, 2500.00),
 (8, 10, 2, 900.00, 1800.00),
 (9, 4, 2, 1200.00, 2400.00),
 (10, 12, 1, 750.00, 750.00), (10, 15, 1, 700.00, 700.00),
 (11, 1, 1, 3500.00, 3500.00),
 (12, 16, 1, 800.00, 800.00), (12, 7, 1, 1000.00, 1000.00);

INSERT INTO reviews (product_id, user_id, rating, comment, created_at) VALUES
 (1,  5, 5, 'Beautiful saree, excellent quality and the gold border is lovely!', DATE_SUB(NOW(), INTERVAL 30 DAY)),
 (6,  5, 4, 'Very comfortable kurta. Fits true to size.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
 (11, 6, 5, 'Great sandals, super comfortable from day one.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
 (3,  6, 4, 'Warm and soft. The natural dye colour is gorgeous.', DATE_SUB(NOW(), INTERVAL 5 DAY)),
 (10, 6, 5, 'Love that every tote is unique. Sturdy too.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
 (8,  7, 5, 'My son loves it. Soft fabric, no itching.', DATE_SUB(NOW(), INTERVAL 2 DAY));
