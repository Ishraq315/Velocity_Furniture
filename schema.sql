-- ============================================================
-- VELOCITY FURNITURE SHOP - MYSQL DATABASE SCHEMA
-- Complete database structure for the furniture eCommerce system
-- ============================================================

-- Create Database
CREATE DATABASE IF NOT EXISTS velocity_furniture;
USE velocity_furniture;

-- ============================================================
-- 1. USERS TABLE
-- ============================================================
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    role ENUM('CUSTOMER', 'ADMIN') DEFAULT 'CUSTOMER',
    status ENUM('ACTIVE', 'INACTIVE', 'BLOCKED') DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 2. CATEGORIES TABLE
-- ============================================================
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    status ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 3. PRODUCTS TABLE
-- ============================================================
CREATE TABLE products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    image_url VARCHAR(500),
    status ENUM('ACTIVE', 'INACTIVE', 'OUT_OF_STOCK') DEFAULT 'ACTIVE',
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_status (status),
    INDEX idx_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 4. ADDRESSES TABLE
-- ============================================================
CREATE TABLE addresses (
    address_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_type ENUM('HOME', 'OFFICE', 'OTHER') DEFAULT 'HOME',
    full_address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'Bangladesh',
    phone VARCHAR(15),
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 5. ORDERS TABLE
-- ============================================================
CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    address_id INT,
    total_amount DECIMAL(10, 2) NOT NULL,
    discount_amount DECIMAL(10, 2) DEFAULT 0.00,
    tax_amount DECIMAL(10, 2) DEFAULT 0.00,
    final_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('CASH_ON_DELIVERY', 'CARD', 'BKASH', 'NAGAD', 'ROCKET') DEFAULT 'CASH_ON_DELIVERY',
    payment_status ENUM('PENDING', 'PAID', 'FAILED', 'REFUNDED') DEFAULT 'PENDING',
    order_status ENUM('PENDING', 'CONFIRMED', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED') DEFAULT 'PENDING',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (address_id) REFERENCES addresses(address_id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_order_number (order_number),
    INDEX idx_status (order_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 6. ORDER ITEMS TABLE
-- ============================================================
CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_order (order_id),
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 7. CART TABLE
-- ============================================================
CREATE TABLE cart (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 8. WISHLIST TABLE
-- ============================================================
CREATE TABLE wishlist (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 9. COUPONS TABLE
-- ============================================================
CREATE TABLE coupons (
    coupon_id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_code VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    discount_type ENUM('PERCENTAGE', 'FLAT') NOT NULL,
    discount_value DECIMAL(10, 2) NOT NULL,
    min_order_amount DECIMAL(10, 2) DEFAULT 0.00,
    max_discount_amount DECIMAL(10, 2),
    usage_limit INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    valid_from DATE NOT NULL,
    valid_until DATE NOT NULL,
    status ENUM('ACTIVE', 'INACTIVE', 'EXPIRED') DEFAULT 'ACTIVE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_code (coupon_code),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 10. REVIEWS TABLE
-- ============================================================
CREATE TABLE reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT CHECK (rating BETWEEN 1 AND 5),
    review_text TEXT,
    status ENUM('PENDING', 'APPROVED', 'REJECTED') DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 11. SUPPORT TICKETS TABLE
-- ============================================================
CREATE TABLE support_tickets (
    ticket_id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(50) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED') DEFAULT 'OPEN',
    priority ENUM('LOW', 'MEDIUM', 'HIGH') DEFAULT 'MEDIUM',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- 12. SETTINGS TABLE (Admin Configuration)
-- ============================================================
CREATE TABLE settings (
    setting_id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- INSERT SAMPLE DATA
-- ============================================================

-- Insert Categories
INSERT INTO categories (category_name, description) VALUES
('Sofa', 'Comfortable sofas for living rooms'),
('Chair', 'Office and dining chairs'),
('Table', 'Dining and coffee tables'),
('Bed', 'King, queen, and single beds'),
('Wardrobe', 'Storage wardrobes'),
('Shelf', 'Book and display shelves');

-- Insert Admin User (password: admin123)
INSERT INTO users (username, email, password_hash, full_name, phone, role) VALUES
('admin', 'admin@velocity.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', '01812345678', 'ADMIN');

-- Insert Sample Customer (password: customer123)
INSERT INTO users (username, email, password_hash, full_name, phone, role) VALUES
('customer', 'customer@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '01798765432', 'CUSTOMER');

-- Insert Products
INSERT INTO products (product_name, description, category_id, price, stock_quantity, image_url) VALUES
('Modern Sofa', 'Elegant modern sofa for living room', 1, 16000.00, 25, 'image/sofaa.png'),
('Classic Sofa', 'Traditional style comfortable sofa', 1, 15000.00, 30, 'image/sofa1.png'),
('Office Chair', 'Ergonomic office chair with lumbar support', 2, 7000.00, 40, 'image/chair.png'),
('Dining Chair', 'Wooden dining chair set', 2, 8000.00, 35, 'image/chair1.png'),
('Wooden Table', 'Solid wood dining table', 3, 10000.00, 20, 'image/table1.png'),
('Modern Table', 'Contemporary style table', 3, 9000.00, 25, 'image/table.png'),
('King Size Bed', 'Spacious king size bed with storage', 4, 19000.00, 15, 'image/bed.png'),
('Queen Size Bed', 'Comfortable queen size bed', 4, 18000.00, 20, 'image/bed1.png'),
('Single Bed', 'Compact single bed for small rooms', 4, 17000.00, 30, 'image/bed3.png'),
('Wardrobe Standard', 'Large storage wardrobe', 5, 18000.00, 12, 'image/wardrop.png'),
('Wardrobe Premium', 'Premium wardrobe with mirror', 5, 20000.00, 10, 'image/wardrop1.png'),
('Book Shelf', 'Multi-tier book storage shelf', 6, 12000.00, 25, 'image/shelf1.png');

-- Insert Sample Coupon
INSERT INTO coupons (coupon_code, description, discount_type, discount_value, min_order_amount, valid_from, valid_until) VALUES
('WELCOME10', 'Welcome discount for new customers', 'PERCENTAGE', 10.00, 5000.00, '2025-01-01', '2025-12-31'),
('FLAT500', 'Flat 500 taka off on orders above 10000', 'FLAT', 500.00, 10000.00, '2025-01-01', '2025-12-31');

-- Insert Settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'VELOCITY Furniture Shop', 'text', 'Website name'),
('tax_rate', '5', 'number', 'Tax percentage (GST/VAT)'),
('currency', 'BDT', 'text', 'Currency symbol'),
('free_shipping_threshold', '50000', 'number', 'Free shipping for orders above this amount'),
('contact_email', 'info@velocity.com', 'text', 'Contact email'),
('contact_phone', '+880 181-XXXXXXX', 'text', 'Contact phone number');

-- ============================================================
-- USEFUL VIEWS FOR REPORTING
-- ============================================================

-- View: Product Sales Summary
CREATE OR REPLACE VIEW vw_product_sales AS
SELECT 
    p.product_id,
    p.product_name,
    c.category_name,
    COUNT(oi.order_item_id) as total_orders,
    SUM(oi.quantity) as total_quantity_sold,
    SUM(oi.subtotal) as total_revenue
FROM products p
LEFT JOIN order_items oi ON p.product_id = oi.product_id
LEFT JOIN categories c ON p.category_id = c.category_id
GROUP BY p.product_id, p.product_name, c.category_name;

-- View: Customer Order Summary
CREATE OR REPLACE VIEW vw_customer_orders AS
SELECT 
    u.user_id,
    u.full_name,
    u.email,
    COUNT(o.order_id) as total_orders,
    SUM(o.final_amount) as total_spent,
    MAX(o.created_at) as last_order_date
FROM users u
LEFT JOIN orders o ON u.user_id = o.user_id
WHERE u.role = 'CUSTOMER'
GROUP BY u.user_id, u.full_name, u.email;

-- ============================================================
-- STORED PROCEDURES
-- ============================================================

-- Procedure: Create New Order
DELIMITER //
CREATE PROCEDURE sp_create_order(
    IN p_user_id INT,
    IN p_address_id INT,
    IN p_total_amount DECIMAL(10,2),
    IN p_payment_method VARCHAR(50),
    OUT p_order_id INT,
    OUT p_order_number VARCHAR(50)
)
BEGIN
    DECLARE v_order_number VARCHAR(50);
    
    -- Generate order number
    SET v_order_number = CONCAT('ORD-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD(FLOOR(RAND() * 10000), 4, '0'));
    
    -- Insert order
    INSERT INTO orders (order_number, user_id, address_id, total_amount, final_amount, payment_method)
    VALUES (v_order_number, p_user_id, p_address_id, p_total_amount, p_total_amount, p_payment_method);
    
    SET p_order_id = LAST_INSERT_ID();
    SET p_order_number = v_order_number;
END //
DELIMITER ;

-- Procedure: Apply Coupon
DELIMITER //
CREATE PROCEDURE sp_apply_coupon(
    IN p_coupon_code VARCHAR(50),
    IN p_order_amount DECIMAL(10,2),
    OUT p_discount_amount DECIMAL(10,2),
    OUT p_is_valid BOOLEAN,
    OUT p_message VARCHAR(255)
)
BEGIN
    DECLARE v_discount_type VARCHAR(20);
    DECLARE v_discount_value DECIMAL(10,2);
    DECLARE v_min_order DECIMAL(10,2);
    DECLARE v_max_discount DECIMAL(10,2);
    DECLARE v_usage_limit INT;
    DECLARE v_used_count INT;
    DECLARE v_valid_until DATE;
    
    -- Get coupon details
    SELECT discount_type, discount_value, min_order_amount, max_discount_amount, 
           usage_limit, used_count, valid_until
    INTO v_discount_type, v_discount_value, v_min_order, v_max_discount, 
         v_usage_limit, v_used_count, v_valid_until
    FROM coupons
    WHERE coupon_code = p_coupon_code AND status = 'ACTIVE';
    
    -- Check if coupon exists
    IF v_discount_type IS NULL THEN
        SET p_is_valid = FALSE;
        SET p_message = 'Invalid coupon code';
        SET p_discount_amount = 0;
    -- Check expiry
    ELSEIF v_valid_until < CURDATE() THEN
        SET p_is_valid = FALSE;
        SET p_message = 'Coupon has expired';
        SET p_discount_amount = 0;
    -- Check usage limit
    ELSEIF v_usage_limit IS NOT NULL AND v_used_count >= v_usage_limit THEN
        SET p_is_valid = FALSE;
        SET p_message = 'Coupon usage limit reached';
        SET p_discount_amount = 0;
    -- Check minimum order amount
    ELSEIF p_order_amount < v_min_order THEN
        SET p_is_valid = FALSE;
        SET p_message = CONCAT('Minimum order amount is ', v_min_order);
        SET p_discount_amount = 0;
    ELSE
        SET p_is_valid = TRUE;
        SET p_message = 'Coupon applied successfully';
        
        -- Calculate discount
        IF v_discount_type = 'PERCENTAGE' THEN
            SET p_discount_amount = (p_order_amount * v_discount_value / 100);
            IF v_max_discount IS NOT NULL AND p_discount_amount > v_max_discount THEN
                SET p_discount_amount = v_max_discount;
            END IF;
        ELSE -- FLAT discount
            SET p_discount_amount = v_discount_value;
        END IF;
    END IF;
END //
DELIMITER ;

-- ============================================================
-- INDEXES FOR PERFORMANCE
-- ============================================================

-- Additional indexes for frequently queried columns
CREATE INDEX idx_order_created_at ON orders(created_at);
CREATE INDEX idx_product_views ON products(views);
CREATE INDEX idx_user_role ON users(role);
CREATE INDEX idx_order_payment_status ON orders(payment_status);

-- ============================================================
-- END OF SCHEMA
-- ============================================================