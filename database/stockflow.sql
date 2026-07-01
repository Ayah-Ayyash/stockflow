
CREATE DATABASE IF NOT EXISTS stockflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stockflow_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS stock_movements;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    address VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    category_id INT UNSIGNED NOT NULL,
    supplier_id INT UNSIGNED NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    quantity INT NOT NULL DEFAULT 0,
    image VARCHAR(255) NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_products_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_products_name (name),
    INDEX idx_products_category (category_id),
    INDEX idx_products_supplier (supplier_id)
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    movement_type ENUM('in', 'out', 'adjust') NOT NULL,
    quantity_change INT NOT NULL,
    previous_quantity INT NOT NULL,
    new_quantity INT NOT NULL,
    notes VARCHAR(500) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_movements_product FOREIGN KEY (product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_movements_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_movements_product_date (product_id, created_at),
    INDEX idx_movements_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT UNSIGNED NULL,
    description VARCHAR(500) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_logs_user_date (user_id, created_at)
) ENGINE=InnoDB;

-- بيانات تجريبية. كلمات المرور:
-- osamaayyash710@gmail.com / osama1234
-- osama@gmail.com / User@123

INSERT INTO users (full_name, email, password, role, status) VALUES
('مدير النظام', 'osamaayyash710@gmail.com', '$2y$12$88RiPSqjWduQA99B4PdMZep0Yw3VCKblWzGUhZaVEkCTUTK0fcFFe', 'admin', 1),
('مستخدم تجريبي', 'osama@gmail.com', '$2y$12$/ExfcUBpPvZkALyGbado/.HEY2H4lq0aLnvoy0E/eAxAh.BZpq1Xy', 'user', 1);

INSERT INTO categories (name, description) VALUES
('إلكترونيات', 'أجهزة وملحقات إلكترونية'),
('قرطاسية', 'أدوات مكتبية وتعليمية'),
('إكسسوارات', 'منتجات وإكسسوارات متنوعة');

INSERT INTO suppliers (name, phone, email, address) VALUES
('شركة النور للتوريد', '0599000001', 'sales@alnoor.local', 'غزة'),
('مؤسسة القمة التجارية', '0599000002', 'info@alqimma.local', 'خانيونس'),
('مكتبة المعرفة', '0599000003', 'orders@knowledge.local', 'غزة');

INSERT INTO products (product_code, name, description, category_id, supplier_id, price, quantity, status) VALUES
('SF-101', 'سماعات لاسلكية', 'سماعات بلوتوث للاستخدام اليومي.', 1, 1, 85.00, 12, 1),
('SF-102', 'دفتر ملاحظات A5', 'دفتر عملي بغلاف صلب.', 2, 3, 12.50, 30, 1),
('SF-103', 'حافظة هاتف شفافة', 'حافظة مرنة لهواتف متعددة.', 3, 2, 18.00, 5, 1);

INSERT INTO stock_movements (product_id, user_id, movement_type, quantity_change, previous_quantity, new_quantity, notes) VALUES
(1, 1, 'in', 12, 0, 12, 'رصيد افتتاحي'),
(2, 1, 'in', 30, 0, 30, 'رصيد افتتاحي'),
(3, 1, 'in', 5, 0, 5, 'رصيد افتتاحي');
