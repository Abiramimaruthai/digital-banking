<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

try {
    // Check if customers table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'customers'");
    $exists = $stmt->rowCount() > 0;

    if (!$exists) {
        // Create customers table
        $sql = "CREATE TABLE customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            phone VARCHAR(20) NOT NULL,
            password VARCHAR(255) NOT NULL,
            account_number VARCHAR(10) NOT NULL UNIQUE,
            balance DECIMAL(10,2) DEFAULT 0.00,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($sql);
        echo "Customers table created successfully!<br>";
    } else {
        echo "Customers table already exists.<br>";
    }

    echo "<br><a href='register.php'>Go to Registration Page</a>";

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>