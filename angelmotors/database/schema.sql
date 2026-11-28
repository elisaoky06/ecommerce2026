-- =====================================================================
-- AngelMotors database schema
-- Target: MySQL 5.7+ / 8.x or MariaDB 10.3+ (InnoDB, utf8mb4)
--
-- Import into an EXISTING, EMPTY database (create it in phpMyAdmin or
-- cPanel first). This file does not CREATE DATABASE so it works on
-- shared hosting where the database name is assigned for you.
--
-- WARNING: drops and recreates every AngelMotors table.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS faqs;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS team_members;
DROP TABLE IF EXISTS booking_status_history;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS product_fitment;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS brands;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS vehicles;
DROP TABLE IF EXISTS vehicle_models;
DROP TABLE IF EXISTS vehicle_makes;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Users and roles
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name      VARCHAR(60)  NOT NULL,
    last_name       VARCHAR(60)  NOT NULL,
    email           VARCHAR(190) NOT NULL,
    phone           VARCHAR(20)  NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at   DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Vehicle reference data: makes -> models (with production year range)
-- Years are stored as a range on the model instead of a separate
-- one-row-per-year table. Year dropdowns are built from the range.
-- ---------------------------------------------------------------------
CREATE TABLE vehicle_makes (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL,
    slug        VARCHAR(100) NOT NULL,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_makes_name (name),
    UNIQUE KEY uq_makes_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicle_models (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    make_id     INT UNSIGNED NOT NULL,
    name        VARCHAR(80)  NOT NULL,
    slug        VARCHAR(100) NOT NULL,
    year_start  SMALLINT UNSIGNED NOT NULL,
    year_end    SMALLINT UNSIGNED NULL COMMENT 'NULL = still in production',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_models_make_name (make_id, name),
    UNIQUE KEY uq_models_make_slug (make_id, slug),
    CONSTRAINT fk_models_make FOREIGN KEY (make_id) REFERENCES vehicle_makes(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_models_years CHECK (year_end IS NULL OR year_end >= year_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Customer "saved vehicles" (My Garage)
CREATE TABLE vehicles (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL,
    model_id            INT UNSIGNED NOT NULL,
    year                SMALLINT UNSIGNED NOT NULL,
    nickname            VARCHAR(60)  NULL,
    registration_number VARCHAR(20)  NULL COMMENT 'e.g. GR 1234-21',
    is_default          TINYINT(1)   NOT NULL DEFAULT 0,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_vehicles_user (user_id),
    CONSTRAINT fk_vehicles_user  FOREIGN KEY (user_id)  REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_vehicles_model FOREIGN KEY (model_id) REFERENCES vehicle_models(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catalogue
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id   INT UNSIGNED NULL,
    name        VARCHAR(80)  NOT NULL,
    slug        VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    icon        VARCHAR(60)  NULL COMMENT 'icon key used by the front end',
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_parent (parent_id),
    CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brands (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL,
    slug        VARCHAR(100) NOT NULL,
    logo_path   VARCHAR(255) NULL,
    country     VARCHAR(60)  NULL,
    is_oem      TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Original equipment manufacturer',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_brands_name (name),
    UNIQUE KEY uq_brands_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id         INT UNSIGNED NOT NULL,
    brand_id            INT UNSIGNED NULL,
    sku                 VARCHAR(40)  NOT NULL,
    name                VARCHAR(160) NOT NULL,
    slug                VARCHAR(180) NOT NULL,
    short_description   VARCHAR(255) NULL,
    description         TEXT         NULL,
    price               DECIMAL(10,2) NOT NULL,
    compare_at_price    DECIMAL(10,2) NULL COMMENT 'Original price when on offer',
    stock_qty           INT          NOT NULL DEFAULT 0,
    low_stock_threshold INT          NOT NULL DEFAULT 5,
    is_genuine          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Shows the genuine-parts badge',
    is_universal        TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Fits any vehicle (oils, wipers, etc.)',
    warranty_months     TINYINT UNSIGNED NOT NULL DEFAULT 0,
    is_featured         TINYINT(1)   NOT NULL DEFAULT 0,
    is_active           TINYINT(1)   NOT NULL DEFAULT 1,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_products_sku  (sku),
    UNIQUE KEY uq_products_slug (slug),
    KEY idx_products_category (category_id),
    KEY idx_products_brand    (brand_id),
    KEY idx_products_active_price (is_active, price),
    FULLTEXT KEY ft_products_search (name, short_description, description),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_products_brand    FOREIGN KEY (brand_id)    REFERENCES brands(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_products_price CHECK (price >= 0),
    CONSTRAINT chk_products_stock CHECK (stock_qty >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    path        VARCHAR(255) NOT NULL COMMENT 'Relative to project root, e.g. uploads/products/x.webp',
    alt_text    VARCHAR(160) NULL,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    is_primary  TINYINT(1)   NOT NULL DEFAULT 0,
    KEY idx_images_product (product_id, sort_order),
    CONSTRAINT fk_images_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which vehicles a part fits. One row = one model over a year range.
-- Query: WHERE model_id = ? AND ? BETWEEN year_from AND year_to
CREATE TABLE product_fitment (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    model_id    INT UNSIGNED NOT NULL,
    year_from   SMALLINT UNSIGNED NOT NULL,
    year_to     SMALLINT UNSIGNED NOT NULL,
    notes       VARCHAR(160) NULL COMMENT 'e.g. 1.8L petrol only, front axle',
    UNIQUE KEY uq_fitment (product_id, model_id, year_from, year_to),
    KEY idx_fitment_lookup (model_id, year_from, year_to),
    CONSTRAINT fk_fitment_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_fitment_model   FOREIGN KEY (model_id)   REFERENCES vehicle_models(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_fitment_years CHECK (year_to >= year_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    title       VARCHAR(120) NULL,
    body        TEXT         NULL,
    is_verified_purchase TINYINT(1) NOT NULL DEFAULT 0,
    is_approved TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reviews_once (product_id, user_id),
    KEY idx_reviews_product (product_id, is_approved),
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user    FOREIGN KEY (user_id)    REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Cart: one row per product per owner. The owner is either a logged-in
-- user (user_id) or a guest (session_key). The guest cart is merged
-- into the user cart at login.
-- ---------------------------------------------------------------------
CREATE TABLE cart (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    session_key VARCHAR(64)  NULL,
    product_id  INT UNSIGNED NOT NULL,
    quantity    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    added_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_user_product    (user_id, product_id),
    UNIQUE KEY uq_cart_session_product (session_key, product_id),
    CONSTRAINT fk_cart_user    FOREIGN KEY (user_id)    REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_cart_qty CHECK (quantity >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Orders and payments
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number    VARCHAR(24)  NOT NULL COMMENT 'Customer-facing, e.g. AM-261127-4F2A',
    user_id         INT UNSIGNED NOT NULL,
    status          ENUM('pending','processing','ready_for_pickup','out_for_delivery','completed','cancelled')
                    NOT NULL DEFAULT 'pending',
    payment_status  ENUM('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
    fulfilment      ENUM('pickup','delivery') NOT NULL DEFAULT 'pickup',
    subtotal        DECIMAL(10,2) NOT NULL,
    delivery_fee    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total           DECIMAL(10,2) NOT NULL,
    currency        CHAR(3)      NOT NULL DEFAULT 'GHS',
    contact_name    VARCHAR(120) NOT NULL,
    contact_phone   VARCHAR(20)  NOT NULL,
    contact_email   VARCHAR(190) NOT NULL,
    delivery_address VARCHAR(255) NULL,
    delivery_city   VARCHAR(80)  NULL,
    delivery_region VARCHAR(80)  NULL,
    delivery_lat    DECIMAL(9,6) NULL,
    delivery_lng    DECIMAL(9,6) NULL,
    delivery_landmark VARCHAR(160) NULL COMMENT 'e.g. opposite the Shell station',
    customer_notes  VARCHAR(500) NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_orders_number (order_number),
    KEY idx_orders_user   (user_id, created_at),
    KEY idx_orders_status (status, created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Name, SKU and price are copied at purchase time so history stays
-- correct if the product is later edited or deleted.
CREATE TABLE order_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL,
    product_id      INT UNSIGNED NULL,
    product_name    VARCHAR(160) NOT NULL,
    sku             VARCHAR(40)  NOT NULL,
    unit_price      DECIMAL(10,2) NOT NULL,
    quantity        SMALLINT UNSIGNED NOT NULL,
    line_total      DECIMAL(10,2) NOT NULL,
    KEY idx_items_order (order_id),
    KEY idx_items_product (product_id),
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_items_qty CHECK (quantity >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per Paystack transaction attempt. An order can have several
-- attempts (e.g. a failed MoMo prompt followed by a card payment).
CREATE TABLE payments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id         INT UNSIGNED NOT NULL,
    provider         VARCHAR(20)  NOT NULL DEFAULT 'paystack',
    reference        VARCHAR(64)  NOT NULL,
    amount           DECIMAL(10,2) NOT NULL,
    currency         CHAR(3)      NOT NULL DEFAULT 'GHS',
    channel          VARCHAR(30)  NULL COMMENT 'card, mobile_money, bank ...',
    status           ENUM('initialized','success','failed','abandoned') NOT NULL DEFAULT 'initialized',
    gateway_response VARCHAR(255) NULL,
    raw_response     MEDIUMTEXT   NULL COMMENT 'JSON from verify endpoint, for audit',
    paid_at          DATETIME     NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_payments_reference (reference),
    KEY idx_payments_order (order_id),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Servicing
-- ---------------------------------------------------------------------
CREATE TABLE services (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL,
    slug              VARCHAR(120) NOT NULL,
    short_description VARCHAR(255) NULL,
    description       TEXT         NULL,
    image_path        VARCHAR(255) NULL,
    price_from        DECIMAL(10,2) NULL COMMENT 'Shown as "from GHS x"; NULL = quote on inspection',
    duration_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    is_highlighted    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'The red card in the bento grid',
    sort_order        SMALLINT     NOT NULL DEFAULT 0,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY uq_services_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Slot capacity (number of service bays) and opening hours live in
-- config.php, so double-booking is checked in code against that limit.
CREATE TABLE bookings (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_ref     VARCHAR(20)  NOT NULL COMMENT 'Customer-facing, e.g. BK-261127-07',
    user_id         INT UNSIGNED NOT NULL,
    service_id      INT UNSIGNED NOT NULL,
    vehicle_id      INT UNSIGNED NULL COMMENT 'Saved vehicle, if chosen',
    vehicle_label   VARCHAR(120) NOT NULL COMMENT 'Snapshot, e.g. 2012 Toyota Corolla',
    booking_date    DATE         NOT NULL,
    time_slot       TIME         NOT NULL,
    status          ENUM('pending','confirmed','in_progress','completed','cancelled')
                    NOT NULL DEFAULT 'pending',
    customer_notes  VARCHAR(500) NULL,
    admin_notes     VARCHAR(500) NULL,
    quoted_price    DECIMAL(10,2) NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bookings_ref (booking_ref),
    KEY idx_bookings_schedule (booking_date, time_slot, status),
    KEY idx_bookings_user (user_id, booking_date),
    CONSTRAINT fk_bookings_user    FOREIGN KEY (user_id)    REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_service FOREIGN KEY (service_id) REFERENCES services(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_bookings_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Timeline shown on the customer's booking-tracking page.
CREATE TABLE booking_status_history (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id  INT UNSIGNED NOT NULL,
    status      ENUM('pending','confirmed','in_progress','completed','cancelled') NOT NULL,
    note        VARCHAR(255) NULL,
    changed_by  INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_bsh_booking (booking_id, created_at),
    CONSTRAINT fk_bsh_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_bsh_user    FOREIGN KEY (changed_by) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Team ("Meet The Angels" page). Managed in Admin -> Team.
-- ---------------------------------------------------------------------
CREATE TABLE team_members (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100) NOT NULL,
    role             VARCHAR(100) NOT NULL COMMENT 'e.g. Founder & CEO, Senior Mechanic',
    bio              VARCHAR(600) NULL,
    specialties      VARCHAR(255) NULL COMMENT 'Comma-separated, shown as tags',
    years_experience TINYINT UNSIGNED NULL,
    photo_path       VARCHAR(255) NULL COMMENT 'Relative to project root, e.g. uploads/team/x.jpg',
    facebook_url     VARCHAR(255) NULL,
    instagram_url    VARCHAR(255) NULL,
    linkedin_url     VARCHAR(255) NULL,
    is_lead          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Shown in the centre when the page opens (e.g. the CEO)',
    sort_order       SMALLINT     NOT NULL DEFAULT 0,
    is_active        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_team_active (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Contact page form inbox (Admin -> Messages)
-- ---------------------------------------------------------------------
CREATE TABLE contact_messages (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    email       VARCHAR(190) NOT NULL,
    phone       VARCHAR(20)  NULL,
    message     TEXT         NOT NULL,
    user_id     INT UNSIGNED NULL COMMENT 'Set if the sender was logged in',
    ip_hash     CHAR(64)     NULL COMMENT 'SHA-256 of IP, for spam limiting only',
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_messages_read (is_read, created_at),
    CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- FAQ page (Admin -> FAQ). Answers may use {delivery_fee} {phone} {email} {address}.
-- ---------------------------------------------------------------------
CREATE TABLE faqs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category    VARCHAR(60)  NOT NULL,
    question    VARCHAR(255) NOT NULL,
    answer      TEXT         NOT NULL,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_faqs_active (is_active, category, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Forgot-password links (token stored hashed; 60-minute, single use)
-- ---------------------------------------------------------------------
CREATE TABLE password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL,
    expires_at  DATETIME     NOT NULL,
    used_at     DATETIME     NULL,
    ip_hash     CHAR(64)     NULL COMMENT 'SHA-256 of requester IP, for rate limiting only',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_resets_token (token_hash),
    KEY idx_resets_user (user_id, created_at),
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
