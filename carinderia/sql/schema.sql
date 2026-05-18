CREATE DATABASE IF NOT EXISTS carenderia_db;
USE carenderia_db;

-- USERS TABLE
CREATE TABLE users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    fullname    VARCHAR(100) NOT NULL,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role        ENUM('admin','staff') DEFAULT 'staff',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- INVENTORY TABLE
CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    item_name    VARCHAR(100) NOT NULL,
    quantity     DECIMAL(10,2) NOT NULL DEFAULT 0,
    unit         VARCHAR(20) NOT NULL,
    stock_status ENUM('available','low','out_of_stock') DEFAULT 'available',
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- MENU TABLE
CREATE TABLE menu (
    menu_id        INT AUTO_INCREMENT PRIMARY KEY,
    inventory_id   INT,
    item_name      VARCHAR(100) NOT NULL,
    category       ENUM('meal','drinks','snacks','desserts') NOT NULL,
    price          DECIMAL(10,2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (inventory_id) REFERENCES inventory(inventory_id) ON DELETE SET NULL,
    INDEX idx_category (category),
    INDEX idx_stock (stock_quantity)
);

-- ORDERS TABLE
CREATE TABLE orders (
    order_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    customer_name VARCHAR(100) DEFAULT 'Walk-in',
    total_amount  DECIMAL(10,2) NOT NULL DEFAULT 0,
    order_status  ENUM('pending','completed','cancelled') DEFAULT 'pending',
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_status (order_status),
    INDEX idx_created (created_at)
);

-- ORDER ITEMS TABLE
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id      INT NOT NULL,
    menu_id       INT NOT NULL,
    quantity      INT NOT NULL DEFAULT 1,
    subtotal      DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (menu_id)  REFERENCES menu(menu_id)   ON DELETE CASCADE
);

-- TRANSACTIONS TABLE
CREATE TABLE transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT NOT NULL UNIQUE,
    payment_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cash','gcash','maya') DEFAULT 'cash',
    payment_status ENUM('paid','unpaid','refunded') DEFAULT 'unpaid',
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    INDEX idx_payment_status (payment_status),
    INDEX idx_created (created_at)
);