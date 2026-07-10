-- =====================================================
-- قاعدة بيانات مشروع "قطعتي" - سوق قطع غيار السيارات
-- =====================================================

CREATE DATABASE IF NOT EXISTS qit3ti_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE qit3ti_db;

-- ---------------------------------------------------
-- جدول المستخدمين (مستخدم عادي أو تاجر)
-- ---------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(150)      NOT NULL,
  email         VARCHAR(150)      NULL UNIQUE,
  phone         VARCHAR(30)       NOT NULL UNIQUE,
  password_hash VARCHAR(255)      NOT NULL,
  role          ENUM('user','merchant','admin') NOT NULL DEFAULT 'user',
  status        ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at    TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- جدول المتاجر (لكل تاجر متجر واحد)
-- ---------------------------------------------------
CREATE TABLE stores (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  store_name   VARCHAR(150) NOT NULL,
  description  TEXT NULL,
  city         VARCHAR(100) NULL,
  phone        VARCHAR(30)  NULL,
  logo_path    VARCHAR(255) NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- جدول الفئات
-- ---------------------------------------------------
CREATE TABLE categories (
  id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO categories (name) VALUES
 ('إطارات'), ('بطاريات'), ('زيوت ومواد'), ('فرامل'),
 ('ناقل الحركة'), ('كهرباء ومحركات'), ('إكسسوارات وأدوات'),
 ('فلاتر'), ('أخرى');

-- ---------------------------------------------------
-- جدول المنتجات
-- ---------------------------------------------------
CREATE TABLE products (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  store_id     INT UNSIGNED NOT NULL,
  category_id  INT UNSIGNED NULL,
  name         VARCHAR(200) NOT NULL,
  description  TEXT NULL,
  price        DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantity     INT UNSIGNED NOT NULL DEFAULT 0,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  rating       DECIMAL(2,1) NOT NULL DEFAULT 0,
  reviews_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FULLTEXT KEY ft_name (name)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- صور المنتجات (حتى 6 صور لكل منتج)
-- ---------------------------------------------------
CREATE TABLE product_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- جدول الطلبات
-- ---------------------------------------------------
CREATE TABLE orders (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  store_id       INT UNSIGNED NOT NULL,
  customer_id    INT UNSIGNED NULL,
  customer_name  VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(30)  NULL,
  status         ENUM('new','shipping','done','cancelled') NOT NULL DEFAULT 'new',
  shipping_cost  DECIMAL(10,2) NOT NULL DEFAULT 0,
  commission     DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_amount   DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE,
  FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- عناصر الطلب
-- ---------------------------------------------------
CREATE TABLE order_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  quantity    INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price  DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- المفضلة (Wishlist)
-- ---------------------------------------------------
CREATE TABLE wishlists (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_product (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- طلبات سحب الأرباح
-- ---------------------------------------------------
CREATE TABLE withdrawal_requests (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  store_id   INT UNSIGNED NOT NULL,
  amount     DECIMAL(10,2) NOT NULL,
  status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (store_id) REFERENCES stores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- بيانات تجريبية (اختياري)
-- =====================================================
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('تاجر تجريبي', 'merchant@example.com', '+22212345678', '$2y$10$5Q6b9Z3nQe1r7yS1n0m9fOQd0zC0m6P5N1t9x1yG9c6Z2N9M9q9C.', 'merchant');
-- ملاحظة: كلمة المرور أعلاه هي تجزئة عشوائية للتوضيح فقط، استخدم واجهة التسجيل لإنشاء حسابات حقيقية.

INSERT INTO stores (user_id, store_name, description, city, phone) VALUES
(1, 'متجر البطاريات الأول', 'أفضل بطاريات السيارات في نواكشوط', 'نواكشوط', '+22212345678');
