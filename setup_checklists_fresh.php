<?php
require_once 'config.php';

try {
    // Drop existing tables if they exist (in correct order due to foreign keys)
    $pdo->exec("DROP TABLE IF EXISTS checklist_feedback");
    $pdo->exec("DROP TABLE IF EXISTS checklist_items");
    $pdo->exec("DROP TABLE IF EXISTS checklist_categories");

    // Create checklist_categories table
    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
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
        FOREIGN KEY (customer_id) REFERENCES customers(id)
    )");

    // Insert default categories
    $categories = [
        ['name' => 'Account Opening', 'description' => 'Documents required for opening a new bank account'],
        ['name' => 'Aadhaar Linking', 'description' => 'Requirements for linking Aadhaar with bank account'],
        ['name' => 'Loan Processing', 'description' => 'Documents needed for loan application'],
        ['name' => 'KYC Update', 'description' => 'Documents required for KYC update']
    ];

    $cat_stmt = $pdo->prepare("INSERT INTO checklist_categories (name, description) VALUES (?, ?)");
    foreach ($categories as $cat) {
        $cat_stmt->execute([$cat['name'], $cat['description']]);
        echo "Added category: {$cat['name']}\n";
    }

    // Get inserted category IDs
    $cat_ids = [];
    $stmt = $pdo->query("SELECT id, name FROM checklist_categories");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cat_ids[$row['name']] = $row['id'];
    }

    // Define and insert items for each category
    $items = [
        'Account Opening' => [
            ['name' => 'Passport Size Photos', 'desc' => 'Two recent passport-sized photographs', 'mandatory' => true],
            ['name' => 'ID Proof', 'desc' => 'Aadhaar Card/Passport/Driving License/Voter ID (any one)', 'mandatory' => true],
            ['name' => 'Address Proof', 'desc' => 'Utility Bill/Rental Agreement (not older than 3 months)', 'mandatory' => true],
            ['name' => 'PAN Card', 'desc' => 'Valid PAN Card or Form 60', 'mandatory' => true],
            ['name' => 'Initial Deposit', 'desc' => 'Minimum Rs. 1000 for savings account', 'mandatory' => true]
        ],
        'Aadhaar Linking' => [
            ['name' => 'Original Aadhaar Card', 'desc' => 'Must be valid and active Aadhaar', 'mandatory' => true],
            ['name' => 'Bank Account Details', 'desc' => 'Account number and bank details', 'mandatory' => true],
            ['name' => 'Consent Form', 'desc' => 'Signed Aadhaar linking consent form', 'mandatory' => true],
            ['name' => 'Mobile Number', 'desc' => 'Aadhaar-linked mobile number for OTP', 'mandatory' => true]
        ],
        'Loan Processing' => [
            ['name' => 'Income Proof', 'desc' => 'Last 6 months salary slips', 'mandatory' => true],
            ['name' => 'Bank Statements', 'desc' => 'Last 6 months bank statements', 'mandatory' => true],
            ['name' => 'ID & Address Proof', 'desc' => 'Current valid ID and address documents', 'mandatory' => true],
            ['name' => 'Property Documents', 'desc' => 'For secured loans only', 'mandatory' => false],
            ['name' => 'Employment Proof', 'desc' => 'Current employment verification', 'mandatory' => true]
        ],
        'KYC Update' => [
            ['name' => 'Latest Photo ID', 'desc' => 'Current valid government photo ID', 'mandatory' => true],
            ['name' => 'Recent Address Proof', 'desc' => 'Not older than 3 months', 'mandatory' => true],
            ['name' => 'New Photographs', 'desc' => 'Two recent passport size photos', 'mandatory' => true],
            ['name' => 'KYC Form', 'desc' => 'Filled and signed KYC update form', 'mandatory' => true]
        ]
    ];

    // Insert all items
    $item_stmt = $pdo->prepare("
        INSERT INTO checklist_items (category_id, item_name, description, is_mandatory) 
        VALUES (?, ?, ?, ?)
    ");

    foreach ($items as $cat_name => $cat_items) {
        if (isset($cat_ids[$cat_name])) {
            foreach ($cat_items as $item) {
                $item_stmt->execute([
                    $cat_ids[$cat_name],
                    $item['name'],
                    $item['desc'],
                    $item['mandatory']
                ]);
                echo "Added item '{$item['name']}' to category '$cat_name'\n";
            }
        }
    }

    echo "\nSetup completed successfully!\n";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage() . "\n");
}
?>