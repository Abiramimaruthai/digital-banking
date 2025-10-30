<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Connect without selecting database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Connected to MySQL successfully!\n";

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS digital_banking");
    $pdo->exec("USE digital_banking");
    
    echo "Database 'digital_banking' created/selected successfully!\n";

    // Create tables
    $queries = [
        // Admins table
        "CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",

        // Customers table
        "CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            phone VARCHAR(20) NOT NULL,
            password VARCHAR(255) NOT NULL,
            account_number VARCHAR(10) NOT NULL UNIQUE,
            balance DECIMAL(10,2) DEFAULT 0.00,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",

        // Savings accounts table
        "CREATE TABLE IF NOT EXISTS savings_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT,
            account_number VARCHAR(10) NOT NULL UNIQUE,
            balance DECIMAL(10,2) DEFAULT 0.00,
            interest_rate DECIMAL(4,2) DEFAULT 2.50,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id)
        )",

        // Transactions table
        "CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT,
            account_type ENUM('current', 'savings') NOT NULL,
            type ENUM('deposit', 'withdrawal', 'transfer') NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            description TEXT,
            reference_number VARCHAR(20) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id)
        )",

        // Statements table
        "CREATE TABLE IF NOT EXISTS statements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT,
            account_type ENUM('current', 'savings') NOT NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            generated_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending', 'ready', 'failed') DEFAULT 'pending',
            download_url VARCHAR(255),
            FOREIGN KEY (customer_id) REFERENCES customers(id)
        )"
    ];

    // Execute each query
    foreach ($queries as $query) {
        $pdo->exec($query);
        echo "Table created successfully!\n";
    }

    // Insert default admin if not exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = 'admin'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO admins (username, password) VALUES ('admin', '$admin_password')");
        echo "Default admin account created!\n";
    }

    echo "\nDatabase setup completed successfully!";

} catch(PDOException $e) {
    die("ERROR: " . $e->getMessage());
}