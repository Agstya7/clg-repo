CREATE DATABASE IF NOT EXISTS shopease_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopease_db;
CREATE TABLE IF NOT EXISTS products (
 id VARCHAR(50) PRIMARY KEY, name VARCHAR(120) NOT NULL, category VARCHAR(80) NOT NULL,
 tag VARCHAR(50) NOT NULL DEFAULT '', price DECIMAL(10,2) NOT NULL,
 description VARCHAR(2000) NOT NULL, image_url VARCHAR(500) NOT NULL DEFAULT '',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL, mobile VARCHAR(20) NOT NULL, address VARCHAR(1000) NOT NULL,
 total_amount DECIMAL(10,2) NOT NULL,
 status ENUM('Pending','Processing','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL,
 product_id VARCHAR(50) NULL, product_name VARCHAR(120) NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL, quantity INT UNSIGNED NOT NULL,
 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
 FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS contact_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
 email VARCHAR(190) NOT NULL, subject VARCHAR(150) NOT NULL,
 message VARCHAR(5000) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
INSERT IGNORE INTO products(id,name,category,tag,price,description,image_url) VALUES
('sneakers','Everyday Sneakers','Fashion','Bestseller',1499.00,'Comfortable everyday sneakers with a clean, versatile look.','https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=85'),
('tote','Canvas Everyday Tote','Accessories','Popular',699.00,'A roomy canvas tote for daily errands, classes, and weekends.','https://images.unsplash.com/photo-1590874103328-eac38a683ce7?auto=format&fit=crop&w=900&q=85'),
('lamp','Minimal Table Lamp','Home & Living','New',1299.00,'A warm, minimalist lamp to make your favourite corner feel cosy.','https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=900&q=85'),
('bottle','Insulated Water Bottle','Accessories','Everyday pick',549.00,'A reusable bottle designed to travel with you throughout the day.','https://images.unsplash.com/photo-1602143407151-7111542de6e8?auto=format&fit=crop&w=900&q=85'),
('hoodie','Relaxed Fit Hoodie','Fashion','Comfort pick',1199.00,'A relaxed layer for cool mornings, evenings, and easy weekends.','https://images.unsplash.com/photo-1556821840-3a63f95609a7?auto=format&fit=crop&w=900&q=85'),
('organizer','Desk Organizer','Home & Living','Under ₹500',399.00,'Keep everyday stationery and small essentials neatly in place.','https://images.unsplash.com/photo-1499951360447-b19be8fe80f5?auto=format&fit=crop&w=900&q=85');