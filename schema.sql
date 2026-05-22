CREATE DATABASE IF NOT EXISTS product_shipment CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE product_shipment;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    reset_token VARCHAR(64) NULL,
    reset_expires DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inbound_shipments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inbound_date DATE NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    inbound_shipment_number VARCHAR(80) NOT NULL UNIQUE,
    total_product_quantity INT NOT NULL DEFAULT 0,
    created_by INT NULL,
    updated_by INT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_shipments_product (product_name),
    INDEX idx_shipments_number (inbound_shipment_number),
    CONSTRAINT fk_shipments_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_shipments_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS counting_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shipment_id INT NOT NULL,
    user_id INT NOT NULL,
    counting_date DATE NOT NULL,
    counting_start_time TIME NOT NULL,
    counting_completion_time TIME NOT NULL,
    total_counted_quantity INT NOT NULL DEFAULT 0,
    counted_by_whom VARCHAR(120) NOT NULL,
    remarks TEXT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX idx_counting_date (counting_date),
    INDEX idx_counting_shipment (shipment_id),
    INDEX idx_counting_user (user_id),
    CONSTRAINT fk_counting_shipment FOREIGN KEY (shipment_id) REFERENCES inbound_shipments(id) ON DELETE CASCADE,
    CONSTRAINT fk_counting_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
