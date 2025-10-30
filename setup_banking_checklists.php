<?php
require_once 'config.php';

try {
    // Drop existing tables
    $pdo->exec("DROP TABLE IF EXISTS checklist_feedback");
    $pdo->exec("DROP TABLE IF EXISTS checklist_items");
    $pdo->exec("DROP TABLE IF EXISTS checklist_categories");

    // Create tables with updated structure
    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        category_type ENUM('documents', 'guide') DEFAULT 'documents',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        description TEXT,
        is_mandatory BOOLEAN DEFAULT TRUE,
        additional_info TEXT,
        item_type ENUM('document', 'id_proof', 'form', 'other') DEFAULT 'document',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES checklist_categories(id) ON DELETE CASCADE
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        customer_id INT NOT NULL,
        feedback_text TEXT NOT NULL,
        status ENUM('pending', 'reviewed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES checklist_categories(id) ON DELETE CASCADE,
        FOREIGN KEY (customer_id) REFERENCES customers(id)
    )");

    // Define process categories and their items
    $categories = [
        [
            'name' => 'New Account Opening Guide',
            'description' => 'Documents & items to carry when visiting the bank for account opening',
            'type' => 'documents',
            'items' => [
                ['name' => 'Valid Photo ID Proof (Any one)', 
                 'desc' => 'Must be original, valid government-issued ID', 
                 'info' => "Choose any one of:\n• Aadhaar Card\n• PAN Card\n• Passport\n• Voter ID\n• Driving License", 
                 'type' => 'id_proof',
                 'mandatory' => true],
                
                ['name' => 'Recent Address Proof', 
                 'desc' => 'Must be less than 3 months old', 
                 'info' => "Any one of:\n• Electricity Bill\n• Water Bill\n• Telephone Bill\n• Gas Bill\n• Bank Statement\n• Rent Agreement (Notarized)", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'Passport Size Photos', 
                 'desc' => '2 recent photographs', 
                 'info' => "Requirements:\n• White background\n• Size: 35mm × 45mm\n• Matte finish\n• No glasses\n• Plain background", 
                 'type' => 'document',
                 'mandatory' => true],

                ['name' => 'PAN Card', 
                 'desc' => 'Original PAN Card', 
                 'info' => "• Must be original card\n• Should be clear and legible\n• Laminated cards accepted", 
                 'type' => 'id_proof',
                 'mandatory' => true],

                ['name' => 'Initial Deposit Amount', 
                 'desc' => 'Cash or cheque for minimum balance', 
                 'info' => "Minimum amounts:\n• Savings Account: ₹1,000\n• Current Account: ₹5,000\n• Premium Account: ₹10,000", 
                 'type' => 'other',
                 'mandatory' => true],

                ['name' => 'Income Proof', 
                 'desc' => 'For salary/premium accounts', 
                 'info' => "Any one of:\n• Latest salary slip\n• Form 16\n• Income Tax Return\n• Employment Letter", 
                 'type' => 'document',
                 'mandatory' => false]
            ]
        ],
        [
            'name' => 'Digital Banking Setup Guide',
            'description' => 'Requirements for digital banking registration',
            'type' => 'guide',
            'items' => [
                ['name' => 'Account Details', 
                 'desc' => 'Your bank account information', 
                 'info' => "Required Information:\n• Account Number\n• Branch Name/Code\n• Account Type\n• Mobile Number (registered)", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'Identity Verification', 
                 'desc' => 'Documents for verification', 
                 'info' => "Bring any one:\n• Debit Card\n• Passbook\n• Cheque Book\n• Original ID Proof", 
                 'type' => 'id_proof',
                 'mandatory' => true],
                
                ['name' => 'Mobile Device', 
                 'desc' => 'Registered mobile phone', 
                 'info' => "Requirements:\n• Mobile phone with registered number\n• Working internet connection\n• SMS facility active", 
                 'type' => 'other',
                 'mandatory' => true]
            ]
        ]
        // ... Add more categories as needed
    ];

    // Insert all categories and items
    foreach ($categories as $cat) {
        // Insert category
        $stmt = $pdo->prepare("INSERT INTO checklist_categories (name, description, category_type) VALUES (?, ?, ?)");
        $stmt->execute([$cat['name'], $cat['description'], $cat['type']]);
        $category_id = $pdo->lastInsertId();
        
        echo "Added category: {$cat['name']}\n";

        // Insert items for this category
        $item_stmt = $pdo->prepare("
            INSERT INTO checklist_items 
            (category_id, item_name, description, is_mandatory, additional_info, item_type) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($cat['items'] as $item) {
            $item_stmt->execute([
                $category_id,
                $item['name'],
                $item['desc'],
                $item['mandatory'],
                $item['info'],
                $item['type']
            ]);
            echo "Added item '{$item['name']}' to {$cat['name']}\n";
        }
    }

    echo "\nSetup completed successfully!\n";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage() . "\n");
}
?>