-- WhatsApp Store V1.5 — Multi-business / SaaS foundation
-- Fresh install: create/select your database, then import this file.

CREATE TABLE IF NOT EXISTS businesses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(80) NOT NULL UNIQUE,
    tagline VARCHAR(255) DEFAULT '',
    logo VARCHAR(255) DEFAULT '',
    whatsapp VARCHAR(30) NOT NULL,
    location VARCHAR(255) DEFAULT '',
    hours VARCHAR(255) DEFAULT '',
    delivery_enabled TINYINT(1) NOT NULL DEFAULT 1,
    delivery_note VARCHAR(255) DEFAULT 'Delivery or collection details will be confirmed on WhatsApp.',
    hero_title VARCHAR(180) DEFAULT 'Beauty, care & everyday essentials.',
    hero_text VARCHAR(400) DEFAULT 'Choose your favourites and send your order straight to WhatsApp.',
    hero_image VARCHAR(255) DEFAULT '',
    primary_color VARCHAR(20) DEFAULT '#d8ef63',
    secondary_color VARCHAR(20) DEFAULT '#171717',
    show_hero TINYINT(1) NOT NULL DEFAULT 1,
    show_categories TINYINT(1) NOT NULL DEFAULT 1,
    show_contact TINYINT(1) NOT NULL DEFAULT 1,
    instagram VARCHAR(255) DEFAULT '',
    facebook VARCHAR(255) DEFAULT '',
    tiktok VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id INT UNSIGNED NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_business_category (business_id, name),
    CONSTRAINT fk_category_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) DEFAULT '',
    tag VARCHAR(50) DEFAULT '',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_products_business (business_id),
    INDEX idx_products_category (category_id),
    CONSTRAINT fk_product_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE,
    CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    business_id INT UNSIGNED NOT NULL,
    order_number VARCHAR(40) NOT NULL UNIQUE,
    customer_name VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(40) NOT NULL,
    fulfilment ENUM('Collection','Delivery') NOT NULL DEFAULT 'Collection',
    address_notes TEXT,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('Pending','Confirmed','Preparing','Ready','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    whatsapp_sent TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_business (business_id),
    INDEX idx_orders_status (business_id, status),
    INDEX idx_orders_created (business_id, created_at),
    CONSTRAINT fk_order_business FOREIGN KEY (business_id) REFERENCES businesses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(150) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    INDEX idx_order_items_order (order_id),
    CONSTRAINT fk_order_item_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO businesses
(name, slug, tagline, whatsapp, location, hours, delivery_enabled, delivery_note, hero_title, hero_text, hero_image, primary_color, secondary_color, show_hero, show_categories, show_contact, instagram, facebook, tiktok)
SELECT 'Urban Glow', 'urban-glow', 'Beauty & Care', '27821234567', 'Mafikeng, North West', 'Mon–Sat · 08:00–17:00', 1,
       'Delivery or collection details will be confirmed on WhatsApp.',
       'Beauty, care & everyday essentials.',
       'Choose your favourites and send your order straight to WhatsApp.',
       '', '#d8ef63', '#171717', 1, 1, 1, '', '', ''
WHERE NOT EXISTS (SELECT 1 FROM businesses LIMIT 1);

INSERT INTO categories (business_id, name)
SELECT (SELECT id FROM businesses WHERE slug='urban-glow'), 'Skincare' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE business_id=(SELECT id FROM businesses WHERE slug='urban-glow') AND name='Skincare');
INSERT INTO categories (business_id, name)
SELECT (SELECT id FROM businesses WHERE slug='urban-glow'), 'Body Care' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE business_id=(SELECT id FROM businesses WHERE slug='urban-glow') AND name='Body Care');
INSERT INTO categories (business_id, name)
SELECT (SELECT id FROM businesses WHERE slug='urban-glow'), 'Hair Care' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE business_id=(SELECT id FROM businesses WHERE slug='urban-glow') AND name='Hair Care');
INSERT INTO categories (business_id, name)
SELECT (SELECT id FROM businesses WHERE slug='urban-glow'), 'Beauty' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE business_id=(SELECT id FROM businesses WHERE slug='urban-glow') AND name='Beauty');

-- Use setup_admin.php to create the administrator password hash.

-- V1.5: public store links use index.html?store=<slug>.


-- ============================================================
-- V1.6 PLATFORM OWNER / SAAS CONTROL LAYER
-- Run this section on an existing V1.5 database if the columns
-- do not already exist.
-- ============================================================

ALTER TABLE businesses ADD COLUMN IF NOT EXISTS status ENUM('active','suspended') NOT NULL DEFAULT 'active';
ALTER TABLE businesses ADD COLUMN IF NOT EXISTS plan ENUM('free','pro','premium') NOT NULL DEFAULT 'free';
ALTER TABLE businesses ADD COLUMN IF NOT EXISTS owner_email VARCHAR(190) DEFAULT '';
ALTER TABLE businesses ADD COLUMN IF NOT EXISTS last_active_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS platform_admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT 'Platform Owner',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login_at DATETIME NULL
);

CREATE TABLE IF NOT EXISTS platform_activity (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    platform_admin_id INT NULL,
    action VARCHAR(80) NOT NULL,
    business_id INT NULL,
    details VARCHAR(500) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activity_business (business_id),
    INDEX idx_activity_created (created_at)
);

-- Default platform owner is created by platform/setup.php, not in SQL.


-- ============================================================
-- V1.7 SUBSCRIPTION / PLAN ARCHITECTURE
-- Payment gateway intentionally NOT included.
-- Plans are managed by the platform owner for now.
-- ============================================================

CREATE TABLE IF NOT EXISTS subscription_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_key VARCHAR(40) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    monthly_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    max_products INT NULL,
    max_categories INT NULL,
    analytics_enabled TINYINT(1) NOT NULL DEFAULT 0,
    custom_branding_enabled TINYINT(1) NOT NULL DEFAULT 0,
    advanced_store_builder_enabled TINYINT(1) NOT NULL DEFAULT 0,
    priority_support_enabled TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS business_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    plan_id INT NOT NULL,
    status ENUM('active','trial','past_due','cancelled') NOT NULL DEFAULT 'active',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    renews_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    assigned_by INT NULL,
    notes VARCHAR(500) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sub_business (business_id),
    INDEX idx_sub_status (status)
);

INSERT INTO subscription_plans
(plan_key,name,description,monthly_price,max_products,max_categories,analytics_enabled,custom_branding_enabled,advanced_store_builder_enabled,priority_support_enabled)
SELECT 'free','Free','A simple WhatsApp storefront for getting started.',0.00,25,5,0,0,0,0
WHERE NOT EXISTS (SELECT 1 FROM subscription_plans WHERE plan_key='free');

INSERT INTO subscription_plans
(plan_key,name,description,monthly_price,max_products,max_categories,analytics_enabled,custom_branding_enabled,advanced_store_builder_enabled,priority_support_enabled)
SELECT 'pro','Pro','More products, branding and useful store insights.',149.00,250,20,1,1,1,0
WHERE NOT EXISTS (SELECT 1 FROM subscription_plans WHERE plan_key='pro');

INSERT INTO subscription_plans
(plan_key,name,description,monthly_price,max_products,max_categories,analytics_enabled,custom_branding_enabled,advanced_store_builder_enabled,priority_support_enabled)
SELECT 'premium','Premium','The full storefront toolkit for growing businesses.',299.00,NULL,NULL,1,1,1,1
WHERE NOT EXISTS (SELECT 1 FROM subscription_plans WHERE plan_key='premium');


-- ============================================================
-- V1.9 ANALYTICS
-- Stores lightweight business events for orders and storefront
-- activity. No third-party analytics service is required.
-- ============================================================

CREATE TABLE IF NOT EXISTS store_analytics_events (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    event_type VARCHAR(40) NOT NULL,
    session_key VARCHAR(100) DEFAULT NULL,
    product_id INT DEFAULT NULL,
    order_id INT DEFAULT NULL,
    amount DECIMAL(12,2) DEFAULT NULL,
    metadata JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_analytics_business_date (business_id, created_at),
    INDEX idx_analytics_event_date (business_id, event_type, created_at),
    INDEX idx_analytics_product (business_id, product_id)
);

CREATE TABLE IF NOT EXISTS store_analytics_daily (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    metric_date DATE NOT NULL,
    storefront_views INT NOT NULL DEFAULT 0,
    product_views INT NOT NULL DEFAULT 0,
    add_to_cart INT NOT NULL DEFAULT 0,
    whatsapp_clicks INT NOT NULL DEFAULT 0,
    orders_count INT NOT NULL DEFAULT 0,
    products_sold INT NOT NULL DEFAULT 0,
    revenue DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    UNIQUE KEY uq_business_metric_date (business_id, metric_date),
    INDEX idx_daily_business_date (business_id, metric_date)
);


-- ============================================================
-- V2.0 CUSTOMER STOREFRONT / CART SUPPORT
-- ============================================================

CREATE TABLE IF NOT EXISTS carts (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    session_key VARCHAR(100) NOT NULL,
    customer_name VARCHAR(120) DEFAULT NULL,
    customer_phone VARCHAR(40) DEFAULT NULL,
    status ENUM('active','converted','abandoned') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_business_session (business_id, session_key),
    INDEX idx_cart_business_status (business_id,status)
);

CREATE TABLE IF NOT EXISTS cart_items (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    cart_id BIGINT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_product (cart_id, product_id),
    INDEX idx_cart_items_cart (cart_id)
);

CREATE TABLE IF NOT EXISTS storefront_orders (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    business_id INT NOT NULL,
    cart_id BIGINT DEFAULT NULL,
    order_reference VARCHAR(40) NOT NULL UNIQUE,
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(40) NOT NULL,
    customer_note TEXT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    channel ENUM('whatsapp','web') NOT NULL DEFAULT 'whatsapp',
    status ENUM('pending','confirmed','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_storefront_orders_business (business_id,created_at),
    INDEX idx_storefront_orders_status (business_id,status)
);

CREATE TABLE IF NOT EXISTS storefront_order_items (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    storefront_order_id BIGINT NOT NULL,
    product_id INT DEFAULT NULL,
    product_name VARCHAR(180) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_storefront_order_items_order (storefront_order_id)
);
