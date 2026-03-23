-- ============================================================
--  Shoply Database Schema & Seed Data
--  Import with: mysql -u root -p < shoply.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS shoply CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shoply;

-- ─── USERS ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    phone       VARCHAR(15)  NOT NULL,
    email       VARCHAR(100),
    password    VARCHAR(255) NOT NULL,          -- bcrypt hash
    is_admin    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── ADDRESSES ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS addresses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    full_name   VARCHAR(100) NOT NULL,
    phone       VARCHAR(15)  NOT NULL,
    line1       VARCHAR(200) NOT NULL,
    line2       VARCHAR(200),
    city        VARCHAR(100) NOT NULL,
    state       VARCHAR(100) NOT NULL,
    pincode     VARCHAR(10)  NOT NULL,
    country     VARCHAR(100) NOT NULL DEFAULT 'India',
    is_default  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── PRODUCTS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(200)   NOT NULL,
    description TEXT,
    price       DECIMAL(10,2)  NOT NULL,
    original_price DECIMAL(10,2),
    stock       INT            NOT NULL DEFAULT 0,
    category    VARCHAR(100),
    image       VARCHAR(300),
    is_active   TINYINT(1)     NOT NULL DEFAULT 1,
    created_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── ORDERS ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT             NOT NULL,
    address_id      INT,
    subtotal        DECIMAL(10,2)   NOT NULL,
    shipping        DECIMAL(10,2)   NOT NULL DEFAULT 0.00,
    total           DECIMAL(10,2)   NOT NULL,
    status          ENUM('pending','confirmed','shipped','delivered','cancelled')
                    NOT NULL DEFAULT 'pending',
    payment_method  VARCHAR(50)     NOT NULL DEFAULT 'COD',
    payment_status  ENUM('pending','paid','failed','refunded')
                    NOT NULL DEFAULT 'pending',
    notes           TEXT,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─── ORDER ITEMS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT            NOT NULL,
    product_id  INT            NOT NULL,
    quantity    INT            NOT NULL DEFAULT 1,
    unit_price  DECIMAL(10,2)  NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── TRANSACTIONS ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS transactions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT            NOT NULL,
    amount          DECIMAL(10,2)  NOT NULL,
    method          VARCHAR(50)    NOT NULL,
    status          ENUM('success','failed','pending','refunded') NOT NULL DEFAULT 'pending',
    reference       VARCHAR(200),
    gateway_resp    TEXT,
    created_at      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── SEED: Admin user (password: Admin@1234) ──────────────────
INSERT INTO users (username, phone, email, password, is_admin) VALUES
('admin', '9999999999', 'admin@shoply.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);
-- NOTE: The hash above is bcrypt of "password" — change it after import!
-- To generate a proper hash run: php -r "echo password_hash('Admin@1234', PASSWORD_BCRYPT);"

-- ─── SEED: Demo user (password: Demo@1234) ───────────────────
INSERT INTO users (username, phone, email, password, is_admin) VALUES
('demo_user', '9876543210', 'demo@shoply.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0);

-- ─── SEED: Products ──────────────────────────────────────────
INSERT INTO products (name, description, price, original_price, stock, category, image) VALUES
('Blondie Vintage Shirt',
 'Direct From New York City — Blondie Live At The Old Waldorf. A rare piece of music history turned into wearable art.',
 899.00, 1499.00, 12, 'T-Shirts',
 'imagematerials/Blondie Direct From New York City Blondie Live At The Old Waldorf Vintage Shirt.jpg'),

('Fleetwood Mac Sisters Tee',
 'Sisters Of The Moon 2023 Black Tee. Premium cotton blend with vintage-inspired graphic print.',
 749.00, 1149.00, 8, 'T-Shirts',
 'imagematerials/Fleetwood Mac Sisters Of The Moon 2023 Black T.jpg'),

('GUESS Manga Jacket',
 'Manga-Inspired GUESS Jacket — Gothic Style Meets Luxury. A statement piece that bridges streetwear and high fashion.',
 3499.00, 6999.00, 5, 'Jackets',
 'imagematerials/Manga-Inspired GUESS Jacket #U2013 Gothic Style Meets Luxury.jpg'),

('Radiohead Vintage Tee',
 'Classic Radiohead vintage black T-shirt with original tour artwork. 100% cotton, pre-washed for a soft feel.',
 699.00, 999.00, 15, 'T-Shirts',
 'imagematerials/Radiohead Vintage Black T-Shirt.jpg'),

('Dr Pepper Vintage Shirt',
 'Texas Natural Drink Dr Pepper Short Sleeve Tee. Retro Americana vibes with a modern cut.',
 649.00, 869.00, 20, 'T-Shirts',
 'imagematerials/Texas Natural Drink Dr Pepper Short Sleeve T Shirt.jpg'),

('Vintage Corduroy Jacket',
 'Corduroy And Suede Contrast Lapel Jacket. Earth-tone palette, structured silhouette — effortlessly cool.',
 2899.00, 5299.00, 6, 'Jackets',
 'imagematerials/Vintage Corduroy And Suede Contrast Lapel Jacket.jpg'),

('Fleetwood Mac Rumours Tee',
 'Vintage Fleetwood Mac Rumours Music Aesthetic Inspired Tee. Soft wash, relaxed fit with iconic album art.',
 749.00, 1149.00, 10, 'T-Shirts',
 'imagematerials/Vintage Fleetwood Mac Rumours Music Aesthetic Inpsired Tee.jpg');

-- ─── SEED: Sample address for demo_user ──────────────────────
INSERT INTO addresses (user_id, full_name, phone, line1, city, state, pincode, is_default)
VALUES (2, 'Demo User', '9876543210', '42 MG Road, Near City Mall', 'Bengaluru', 'Karnataka', '560001', 1);

-- ─── SEED: Sample order & transaction ────────────────────────
INSERT INTO orders (user_id, address_id, subtotal, shipping, total, status, payment_method, payment_status)
VALUES (2, 1, 1648.00, 0.00, 1648.00, 'delivered', 'UPI', 'paid');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 1, 899.00),
(1, 4, 1, 749.00);

INSERT INTO transactions (order_id, amount, method, status, reference)
VALUES (1, 1648.00, 'UPI', 'success', 'TXN_DEMO_001');
