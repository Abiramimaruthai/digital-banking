<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

try {
    // Drop and recreate tables to ensure correct structure
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    $pdo->exec("DROP TABLE IF EXISTS transactions");
    $pdo->exec("DROP TABLE IF EXISTS statements");
    $pdo->exec("DROP TABLE IF EXISTS savings_accounts");
    $pdo->exec("DROP TABLE IF EXISTS customers");
    $pdo->exec("DROP TABLE IF EXISTS admins");

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    // Create tables with updated structure
    $pdo->exec("
        CREATE TABLE admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            phone VARCHAR(20) NOT NULL,
            password VARCHAR(255) NOT NULL,
            account_number VARCHAR(10) NOT NULL UNIQUE,
            balance DECIMAL(10,2) DEFAULT 1000.00,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE savings_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            account_number VARCHAR(10) NOT NULL UNIQUE,
            balance DECIMAL(10,2) DEFAULT 10000.00,
            interest_rate DECIMAL(4,2) DEFAULT 2.50,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
        )
    ");

    $pdo->exec("
        CREATE TABLE transactions (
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
        )
    ");

    $pdo->exec("
        CREATE TABLE statements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT NOT NULL,
            account_type ENUM('current', 'savings') NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            generated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending', 'ready', 'failed') DEFAULT 'pending',
            download_url VARCHAR(255),
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
        )
    ");

    // Insert default admin
    $pdo->exec("
        INSERT INTO admins (username, password) VALUES 
        ('admin', '$2y$10$8K1p/95btByJDHxZxuZlYeXrBWGYsV7/TrEH8.4p8MEt.ZWBPhT1.')
    ");

    echo "Tables recreated successfully:\n\n";
    
    // Verify tables
    $tables = ['admins', 'customers', 'savings_accounts', 'transactions', 'statements'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        echo "$table: " . ($stmt->rowCount() > 0 ? "✓ Created" : "✗ Failed") . "\n";
        
        if ($stmt->rowCount() > 0) {
            // Show table structure
            $columns = $pdo->query("SHOW COLUMNS FROM $table");
            echo "\nColumns in $table:\n";
            while ($column = $columns->fetch()) {
                echo "- {$column['Field']} ({$column['Type']})\n";
            }
            echo "\n";
        }
    }

} catch(PDOException $e) {
    die("Database error: " . $e->getMessage());
}