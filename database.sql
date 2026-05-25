-- Create the database if it doesn't exist
CREATE DATABASE IF NOT EXISTS cereals_system;
USE cereals_system;

-- 1. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    address TEXT DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Products Table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    image_path VARCHAR(255) DEFAULT 'images/premium.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Orders Table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    total_price DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    shipping_address TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 4. Order Items Table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- 5. Inquiries Table
CREATE TABLE IF NOT EXISTS inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('pending', 'answered', 'closed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =======================================================
-- INSERT SAMPLE DATA (Seed Data for testing)
-- =======================================================

-- Default Admin Account (Password: admin123)
-- (Using MD5 for simplicity in PHP by default, but password_hash is highly recommended in PHP)
-- For demonstration, let's assume we use password_hash() in PHP. 
-- The hash below is for 'admin123' generated via password_hash() in PHP
INSERT INTO users (fullname, email, phone, password, role) VALUES 
('System Admin', 'admin@cerealstore.com', '0700000000', '$2y$10$wNqfJ8tT.p9Xl0aJ3P.5VOm.yMwB1jY.41w2QY4H.v.YJ4x1xH3Xq', 'admin');

-- Sample Cereals
INSERT INTO products (name, description, price, stock_quantity, image_path) VALUES 
('Premium White Maize', 'High-quality dry maize suitable for milling and boiling.', 150.00, 500, 'images/premium.png'),
('Yellow Beans', 'Grade 1 yellow beans. Fast cooking and delicious.', 250.00, 300, 'images/yellow-beans.png'),
('Green Grams (Ndengu)', 'Large grain green grams cleanly sorted.', 280.00, 200, 'images/grams.png'),
('Pishori Rice', 'Premium fragrant rice suitable for home and hotel cooking.', 220.00, 150, 'images/pishori.png');
