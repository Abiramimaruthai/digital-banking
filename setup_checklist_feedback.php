<?php
require_once 'config.php';

try {
    // Create checklist_feedback table
    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        customer_id INT NOT NULL,
        feedback_text TEXT NOT NULL,
        status ENUM('pending', 'reviewed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        reviewed_at TIMESTAMP NULL,
        reviewed_by INT NULL,
        FOREIGN KEY (category_id) REFERENCES checklist_categories(id) ON DELETE CASCADE,
        FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
        FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL
    )");

    echo "Checklist feedback table created successfully!\n";

} catch (PDOException $e) {
    die("Error setting up checklist feedback table: " . $e->getMessage());
}
?>