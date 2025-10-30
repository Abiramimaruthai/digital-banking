<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

try {
    // Test database connection
    echo "<h2>Testing Database Connection</h2>";
    echo "Database connection successful!<br><br>";

    // Check if admin table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
    $adminTableExists = $stmt->rowCount() > 0;
    echo "Admin table exists: " . ($adminTableExists ? 'Yes' : 'No') . "<br>";

    if ($adminTableExists) {
        // Check admin account
        $stmt = $pdo->query("SELECT * FROM admins");
        $admins = $stmt->fetchAll();
        echo "Number of admin accounts: " . count($admins) . "<br>";

        // Create default admin if none exists
        if (count($admins) === 0) {
            $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
            $stmt->execute(['admin', $admin_password]);
            echo "Default admin account created!<br>";
            echo "Username: admin<br>";
            echo "Password: admin123<br>";
        }
    } else {
        // Create admin table
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        echo "Admin table created!<br>";

        // Create default admin account
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
        $stmt->execute(['admin', $admin_password]);
        echo "Default admin account created!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    }

    // Check if customers table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'customers'");
    $customersTableExists = $stmt->rowCount() > 0;
    echo "<br>Customers table exists: " . ($customersTableExists ? 'Yes' : 'No') . "<br>";

    if (!$customersTableExists) {
        // Create customers table
        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            phone VARCHAR(20) NOT NULL,
            password VARCHAR(255) NOT NULL,
            account_number VARCHAR(10) NOT NULL UNIQUE,
            balance DECIMAL(10,2) DEFAULT 0.00,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        echo "Customers table created!<br>";
    }

    echo "<br><a href='login.php'>Go to Login Page</a>";

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>