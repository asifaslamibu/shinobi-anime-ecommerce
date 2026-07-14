-- ---------------------------------------------------------------------------
-- SHINOBI — schema
-- A product can sit in several categories, and can carry several images,
-- so both are separate tables rather than comma-jammed columns.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS categories (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(160) NOT NULL,
  slug      VARCHAR(180) NOT NULL,
  parent_id INT UNSIGNED NULL,
  depth     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_cat_slug (slug),
  KEY idx_cat_parent (parent_id),
  CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id)
    REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sku               VARCHAR(100) NOT NULL,
  slug              VARCHAR(220) NOT NULL,
  name              VARCHAR(255) NOT NULL,
  short_description TEXT NULL,
  description       MEDIUMTEXT NULL,
  regular_price     DECIMAL(10,2) NULL,
  sale_price        DECIMAL(10,2) NULL,
  -- what the customer actually pays. Stored, not computed on the fly, so it
  -- can be indexed for sorting and range filters.
  price             DECIMAL(10,2) NULL,
  in_stock          TINYINT(1) NOT NULL DEFAULT 1,
  stock             INT NULL,
  featured          TINYINT(1) NOT NULL DEFAULT 0,
  published         TINYINT(1) NOT NULL DEFAULT 1,
  image             VARCHAR(500) NULL,          -- primary image, denormalised for list views
  created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_sku (sku),                      -- the import upserts on this
  KEY idx_slug (slug),
  KEY idx_price (price),
  KEY idx_published (published),
  FULLTEXT KEY ft_search (name, short_description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  url        VARCHAR(500) NOT NULL,
  position   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_img_product (product_id),
  CONSTRAINT fk_img_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- ACCOUNTS & ORDERS
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  -- password_hash() output. A plaintext or md5 password never touches this table.
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('customer','admin') NOT NULL DEFAULT 'customer',
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_no      VARCHAR(20) NOT NULL,          -- human-facing: SHB-000123
  user_id       INT UNSIGNED NULL,             -- NULL = guest checkout
  email         VARCHAR(190) NOT NULL,
  full_name     VARCHAR(160) NOT NULL,
  phone         VARCHAR(60) NULL,
  address       VARCHAR(255) NOT NULL,
  city          VARCHAR(120) NOT NULL,
  postcode      VARCHAR(40) NULL,
  country       VARCHAR(120) NOT NULL DEFAULT 'United States',
  note          TEXT NULL,
  payment       ENUM('cod','card') NOT NULL DEFAULT 'cod',
  status        ENUM('pending','paid','shipped','delivered','cancelled')
                NOT NULL DEFAULT 'pending',
  subtotal      DECIMAL(10,2) NOT NULL DEFAULT 0,
  shipping      DECIMAL(10,2) NOT NULL DEFAULT 0,
  total         DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_order_no (order_no),
  KEY idx_order_user (user_id),
  KEY idx_order_status (status),
  CONSTRAINT fk_order_user FOREIGN KEY (user_id)
    REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NULL,               -- kept even if the product is later deleted
  -- Snapshot the name and price AT PURCHASE TIME. Reading them back off the
  -- products table would silently rewrite a customer's history every time a
  -- price changes.
  name        VARCHAR(255) NOT NULL,
  image       VARCHAR(500) NULL,
  unit_price  DECIMAL(10,2) NOT NULL,
  qty         INT UNSIGNED NOT NULL DEFAULT 1,
  line_total  DECIMAL(10,2) NOT NULL,
  KEY idx_item_order (order_id),
  CONSTRAINT fk_item_order FOREIGN KEY (order_id)
    REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_item_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscribers (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(190) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email (email)   -- signing up twice is not an error, just a no-op
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_categories (
  product_id  INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, category_id),
  KEY idx_pc_cat (category_id),
  CONSTRAINT fk_pc_product FOREIGN KEY (product_id)
    REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_cat FOREIGN KEY (category_id)
    REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
