<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    $host = 'localhost';
    $dbname = 'digital_banking';
    $username = 'root';
    $password = '';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // First, drop the existing admins table
    $pdo->exec("DROP TABLE IF EXISTS admins");
    echo "Old admins table dropped.<br>";

    // Create fresh admins table
    $pdo->exec("CREATE TABLE admins (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "New admins table created.<br>";

    // Create default admin account with password 'admin123'
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
    $stmt->execute(['admin', $admin_password]);
    echo "Default admin account created successfully!<br><br>";
    
    echo "Admin Login Credentials:<br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br><br>";
    
    echo "<a href='login.php'>Go to Login Page</a>";

} catch(PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>