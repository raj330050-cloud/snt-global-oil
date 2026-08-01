-- Database: food_oil_billing_system

CREATE DATABASE IF NOT EXISTS food_oil_billing_system;
USE food_oil_billing_system;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'user') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    email_verified TINYINT(1) DEFAULT 0,
    otp_code VARCHAR(6),
    otp_expiry DATETIME,
    remember_token VARCHAR(255),
    last_login DATETIME,
    last_ip VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Password reset tokens
CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expiry DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Login history
CREATE TABLE login_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    login_time DATETIME,
    logout_time DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Activity logs
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100),
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Categories
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Brands
CREATE TABLE brands (
    id INT PRIMARY KEY AUTO_INCREMENT,
    brand_name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_code VARCHAR(50) UNIQUE NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    oil_type VARCHAR(50),
    category_id INT,
    brand_id INT,
    barcode VARCHAR(50),
    batch_number VARCHAR(50),
    manufacturing_date DATE,
    expiry_date DATE,
    unit VARCHAR(20) DEFAULT 'Litre',
    purchase_price DECIMAL(10,2) NOT NULL,
    selling_price DECIMAL(10,2) NOT NULL,
    stock_quantity DECIMAL(10,2) DEFAULT 0,
    reorder_level DECIMAL(10,2) DEFAULT 5,
    gst_percentage DECIMAL(5,2) DEFAULT 5.00,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Customers
CREATE TABLE customers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_code VARCHAR(20) UNIQUE NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    gst_no VARCHAR(50),
    opening_balance DECIMAL(10,2) DEFAULT 0,
    current_balance DECIMAL(10,2) DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Suppliers
CREATE TABLE suppliers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    supplier_code VARCHAR(20) UNIQUE NOT NULL,
    supplier_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    gst_no VARCHAR(50),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Invoices/Bills
CREATE TABLE invoices (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_number VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT,
    invoice_date DATE NOT NULL,
    due_date DATE,
    subtotal DECIMAL(10,2) NOT NULL,
    discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    discount_value DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    paid_amount DECIMAL(10,2) DEFAULT 0,
    due_amount DECIMAL(10,2) DEFAULT 0,
    payment_method ENUM('cash', 'upi', 'card', 'credit', 'online') DEFAULT 'cash',
    payment_status ENUM('paid', 'unpaid', 'partial', 'pending') DEFAULT 'pending',
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Invoice items
CREATE TABLE invoice_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT,
    product_id INT,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    gst_amount DECIMAL(10,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Purchase orders
CREATE TABLE purchase_orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    po_number VARCHAR(20) UNIQUE NOT NULL,
    supplier_id INT,
    po_date DATE NOT NULL,
    expected_delivery DATE,
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'received', 'cancelled', 'partially_received') DEFAULT 'pending',
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Purchase items
CREATE TABLE purchase_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    purchase_id INT,
    product_id INT,
    quantity DECIMAL(10,2) NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    received_quantity DECIMAL(10,2) DEFAULT 0,
    FOREIGN KEY (purchase_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Expenses
CREATE TABLE expenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    expense_code VARCHAR(20) UNIQUE NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    payment_method ENUM('cash', 'card', 'online') DEFAULT 'cash',
    receipt_no VARCHAR(50),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Company settings
CREATE TABLE company_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(100) NOT NULL,
    company_logo VARCHAR(255),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    gst_no VARCHAR(50),
    invoice_prefix VARCHAR(10) DEFAULT 'INV',
    invoice_footer TEXT,
    currency_symbol VARCHAR(10) DEFAULT '₹',
    date_format VARCHAR(20) DEFAULT 'd-m-Y',
    timezone VARCHAR(50) DEFAULT 'Asia/Kolkata',
    backup_enabled TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user
INSERT INTO users (username, email, password, full_name, phone, role, email_verified) 
VALUES ('admin', 'raj330050@gmail.com', '$2y$10$LSXa33EdVO7wOBOnR/fcweURQMpDVXCfEGe4OeFgV39P0CF5P/wrC', 'Administrator', '9876543210', 'admin', 1);

-- Insert default company settings
INSERT INTO company_settings (company_name, address, phone, email, gst_no, invoice_prefix) 
VALUES ('Food Oil Company', '123, Main Street, City, State - 123456', '+91 9876543210', 'info@foodoil.com', 'GSTIN123456789', 'INV');

-- Insert sample categories
INSERT INTO categories (category_name, description) VALUES 
('Cooking Oil', 'All types of cooking oils'),
('Mustard Oil', 'Pure mustard oil'),
('Olive Oil', 'Extra virgin olive oil'),
('Sunflower Oil', 'Refined sunflower oil'),
('Groundnut Oil', 'Pure groundnut oil'),
('Palm Oil', 'Palm cooking oil'),
('Coconut Oil', 'Pure coconut oil');

-- Insert sample brands
INSERT INTO brands (brand_name, description) VALUES 
('Fortune', 'Fortune cooking oils'),
('Saffola', 'Saffola healthy oils'),
('Dhara', 'Dhara pure oils'),
('Patanjali', 'Patanjali natural oils'),
('Emami', 'Emami health oils'),
('Healthy', 'Healthy cooking oils');

-- Insert sample products
INSERT INTO products (product_code, product_name, oil_type, category_id, brand_id, barcode, batch_number, manufacturing_date, expiry_date, unit, purchase_price, selling_price, stock_quantity, reorder_level, gst_percentage, created_by) VALUES 
('OIL001', 'Fortune Cooking Oil 1L', 'Cooking Oil', 1, 1, '8901234567890', 'BATCH001', '2024-01-01', '2025-01-01', 'Litre', 120.00, 150.00, 100, 20, 5, 1),
('OIL002', 'Fortune Cooking Oil 5L', 'Cooking Oil', 1, 1, '8901234567891', 'BATCH002', '2024-01-01', '2025-01-01', 'Litre', 550.00, 650.00, 50, 10, 5, 1),
('OIL003', 'Saffola Gold 1L', 'Cooking Oil', 1, 2, '8901234567892', 'BATCH003', '2024-01-01', '2025-01-01', 'Litre', 140.00, 180.00, 80, 15, 5, 1),
('OIL004', 'Patanjali Mustard Oil 1L', 'Mustard Oil', 2, 4, '8901234567893', 'BATCH004', '2024-01-01', '2025-01-01', 'Litre', 160.00, 200.00, 60, 10, 5, 1);

-- Insert sample customers
INSERT INTO customers (customer_code, customer_name, phone, email, address, gst_no, created_by) VALUES 
('CUST001', 'Rajesh Kumar', '9876543210', 'rajesh@email.com', '123, Park Street, Mumbai', 'GSTIN123456', 1),
('CUST002', 'Priya Sharma', '9876543211', 'priya@email.com', '456, College Road, Delhi', 'GSTIN123457', 1);

-- Insert sample suppliers
INSERT INTO suppliers (supplier_code, supplier_name, phone, email, address, gst_no, created_by) VALUES 
('SUP001', 'ABC Oil Industries', '9876543212', 'abc@oil.com', 'Industrial Area, Mumbai', 'GSTIN123458', 1),
('SUP002', 'XYZ Oil Refinery', '9876543213', 'xyz@oil.com', 'Refinery Road, Delhi', 'GSTIN123459', 1);

-- Insert sample invoices
INSERT INTO invoices (invoice_number, customer_id, invoice_date, subtotal, discount_type, discount_value, discount_amount, tax_amount, total_amount, paid_amount, due_amount, payment_method, payment_status, created_by) VALUES 
('INV001', 1, CURDATE(), 150.00, 'percentage', 5, 7.50, 7.12, 149.62, 149.62, 0, 'cash', 'paid', 1);

-- Online Orders table for E-commerce Customer Purchase
CREATE TABLE IF NOT EXISTS online_orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(30) UNIQUE NOT NULL,
    product_id INT,
    product_name VARCHAR(150) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    address TEXT NOT NULL,
    city VARCHAR(50),
    state VARCHAR(50),
    pincode VARCHAR(10),
    payment_method VARCHAR(50) NOT NULL DEFAULT 'cod',
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    order_status ENUM('pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);