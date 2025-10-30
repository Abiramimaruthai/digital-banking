-- Create database
CREATE DATABASE IF NOT EXISTS digital_banking;
USE digital_banking;

-- Create admins table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    account_number VARCHAR(10) NOT NULL UNIQUE,
    balance DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create savings_accounts table
CREATE TABLE IF NOT EXISTS savings_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    account_number VARCHAR(10) NOT NULL UNIQUE,
    balance DECIMAL(10,2) DEFAULT 0.00,
    interest_rate DECIMAL(4,2) DEFAULT 2.50,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

-- Create transactions table
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    account_type ENUM('current', 'savings') NOT NULL,
    type ENUM('deposit', 'withdrawal') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description TEXT,
    reference_number VARCHAR(20) NOT NULL UNIQUE,
    balance_after DECIMAL(10,2),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'completed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
);

-- Create statements table
CREATE TABLE IF NOT EXISTS statements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT,
    account_type ENUM('current', 'savings') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    generated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'ready', 'failed') DEFAULT 'pending',
    download_url VARCHAR(255),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

-- Insert default admin account
-- Default credentials: username: admin, password: admin123
INSERT INTO admins (username, password) VALUES 
('admin', '$2y$10$8K1p/95btByJDHxZxuZlYeXrBWGYsV7/TrEH8.4p8MEt.ZWBPhT1.');