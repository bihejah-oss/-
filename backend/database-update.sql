-- =====================================================
-- تحديث قاعدة البيانات - جداول جديدة لمشروع "قطعتي"
-- نفّذ هذا الملف بعد database.sql الأساسي
-- =====================================================

USE qit3ti_db;

-- ---------------------------------------------------
-- إضافة أعمدة لجدول المنتجات (إحصاءات)
-- ---------------------------------------------------
ALTER TABLE products
  ADD COLUMN views_count     INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN cart_adds_count INT UNSIGNED NOT NULL DEFAULT 0;

-- ---------------------------------------------------
-- إضافة أعمدة للطلبات (عنوان، كوبون، ملاحظات)
-- ---------------------------------------------------
ALTER TABLE orders
  ADD COLUMN zone_id        INT UNSIGNED NULL,
  ADD COLUMN coupon_id      INT UNSIGNED NULL,
  ADD COLUMN discount_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN address_line   VARCHAR(255) NULL,
  ADD COLUMN city           VARCHAR(100) NULL,
  ADD COLUMN notes          TEXT NULL;

-- ---------------------------------------------------
-- سلة التسوق
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS cart (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity   INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_product (user_id, product_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- مناطق الشحن (المدن الموريتانية)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS shipping_zones (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(100) NOT NULL,
  cost      DECIMAL(10,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT INTO shipping_zones (name, cost) VALUES
  ('نواكشوط',          150.00),
  ('نواذيبو',          300.00),
  ('روصو',             250.00),
  ('كيفة',             350.00),
  ('عيون العتروس',     350.00),
  ('كيهيدي',          350.00),
  ('سيليبابي',         400.00),
  ('نيمة',             400.00),
  ('تيجيكجة',          400.00),
  ('أكجوجت',           350.00),
  ('ألاك',             300.00),
  ('زويرات',           400.00),
  ('الفديرك',          400.00),
  ('أطار',             400.00),
  ('تيشيت',            450.00),
  ('ودان',             450.00);

-- ---------------------------------------------------
-- كوبونات الخصم
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS coupons (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(50) NOT NULL UNIQUE,
  discount_type ENUM('percentage','fixed') NOT NULL DEFAULT 'fixed',
  amount        DECIMAL(10,2) NOT NULL DEFAULT 0,
  min_order     DECIMAL(10,2) NOT NULL DEFAULT 0,
  expires_at    DATETIME NULL,
  usage_limit   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = unlimited',
  used_count    INT UNSIGNED NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- التقييمات والمراجعات
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS reviews (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  order_id   INT UNSIGNED NULL,
  rating     TINYINT UNSIGNED NOT NULL DEFAULT 5,
  comment    TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_product (user_id, product_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- ردود التجار على التقييمات
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS review_replies (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  review_id   INT UNSIGNED NOT NULL,
  merchant_id INT UNSIGNED NOT NULL,
  reply       TEXT NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_review (review_id),
  FOREIGN KEY (review_id)   REFERENCES reviews(id) ON DELETE CASCADE,
  FOREIGN KEY (merchant_id) REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- إعادة تعيين كلمة المرور
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(150) NOT NULL,
  token_hash VARCHAR(64)  NOT NULL,
  expires_at DATETIME     NOT NULL,
  used_at    DATETIME     NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_token (token_hash),
  INDEX idx_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- الإشعارات
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL COMMENT 'للمستخدمين العاديين',
  store_id   INT UNSIGNED NULL COMMENT 'للتجار',
  type       VARCHAR(50)  NOT NULL DEFAULT 'info',
  title      VARCHAR(200) NOT NULL,
  message    TEXT NOT NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  related_id INT UNSIGNED NULL COMMENT 'معرّف الكيان المرتبط (طلب، منتج...)',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)  REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (store_id) REFERENCES stores(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ربط الكوبون والمنطقة بجدول الطلبات (FK بعد إنشاء الجداول)
ALTER TABLE orders
  ADD CONSTRAINT fk_order_zone   FOREIGN KEY (zone_id)   REFERENCES shipping_zones(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_order_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id)         ON DELETE SET NULL;
