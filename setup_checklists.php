<?php
require_once 'config.php';

try {
    // Create checklist_categories table
    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    // Create checklist_items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        description TEXT,
        is_mandatory BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES checklist_categories(id) ON DELETE CASCADE
    )");

    echo "Checklist tables created successfully!\n";
    
    // Insert some default categories
    $default_categories = [
        ['name' => 'Account Creation', 'description' => 'Documents required for new account opening'],
        ['name' => 'Aadhaar Seeding', 'description' => 'Requirements for linking Aadhaar with bank account'],
        ['name' => 'Loan Application', 'description' => 'Documents needed for loan processing'],
        ['name' => 'KYC Update', 'description' => 'Documents required for KYC update']
    ];

    $stmt = $pdo->prepare("INSERT INTO checklist_categories (name, description) VALUES (?, ?)");
    foreach ($default_categories as $category) {
        try {
            $stmt->execute([$category['name'], $category['description']]);
        } catch (PDOException $e) {
            if ($e->getCode() != 23000) { // Ignore duplicate entry errors
                throw $e;
            }
        }
    }

    echo "Default categories added successfully!\n";

} catch (PDOException $e) {
    die("Error setting up checklist tables: " . $e->getMessage());
}
?>