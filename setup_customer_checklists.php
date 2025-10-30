<?php
require_once 'config.php';

try {
    // Drop existing tables
    $pdo->exec("DROP TABLE IF EXISTS checklist_feedback");
    $pdo->exec("DROP TABLE IF EXISTS checklist_items");
    $pdo->exec("DROP TABLE IF EXISTS checklist_categories");

    // Create tables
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

    // Define updated categories and items
    $categories = [
        [
            'name' => 'New Account Opening Guide',
            'description' => 'Documents & items to carry when visiting the bank for account opening',
            'type' => 'documents',
            'items' => [
                // Identity Proofs
                ['name' => 'Primary ID Proof (Any one)', 
                 'desc' => 'Original copy required', 
                 'info' => "• Aadhaar Card\n• PAN Card\n• Valid Passport\n• Voter ID Card\n• Driving License", 
                 'type' => 'id_proof',
                 'mandatory' => true],
                
                // Address Proofs
                ['name' => 'Address Proof (Any one)', 
                 'desc' => 'Not older than 3 months', 
                 'info' => "• Electricity Bill\n• Telephone/Mobile Bill\n• Gas Connection Bill\n• Property Tax Receipt\n• Rental Agreement (Notarized)", 
                 'type' => 'document',
                 'mandatory' => true],
                
                // Photos and Forms
                ['name' => 'Photographs', 
                 'desc' => 'Recent passport size photos', 
                 'info' => "• 2 passport size photographs\n• White background\n• Must be recent (within 6 months)\n• Size: 35mm x 45mm", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'Initial Deposit', 
                 'desc' => 'Cash or cheque for minimum balance', 
                 'info' => "• Savings Account: ₹1,000\n• Current Account: ₹5,000\n• Bring in cash or cheque\n• Get deposit slip from counter", 
                 'type' => 'other',
                 'mandatory' => true],
                
                ['name' => 'Additional Documents', 
                 'desc' => 'Based on account type', 
                 'info' => "• Salary Account: Employment Letter\n• Student Account: College ID\n• Senior Citizen: Age Proof\n• Minor Account: Birth Certificate", 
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
                 'desc' => 'Keep these ready for registration', 
                 'info' => "• Account Number\n• Branch Details\n• Registered Mobile Number\n• Email ID", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'ID Proof for Verification', 
                 'desc' => 'Required for in-branch registration', 
                 'info' => "• Original ID proof used for account opening\n• Debit Card (if available)\n• Recent Account Statement", 
                 'type' => 'id_proof',
                 'mandatory' => true],
                
                ['name' => 'Mobile Device', 
                 'desc' => 'For OTP verification', 
                 'info' => "• Registered mobile phone\n• Working internet connection\n• Sufficient battery charge", 
                 'type' => 'other',
                 'mandatory' => true]
            ]
        ],
        [
            'name' => 'Loan Application Process',
            'description' => 'Documents needed for loan application',
            'type' => 'documents',
            'items' => [
                ['name' => 'Identity & Address Proof', 
                 'desc' => 'Original documents required', 
                 'info' => "• Aadhaar Card\n• PAN Card\n• Valid Passport\n• Voter ID\n• Driving License\n• Recent utility bills", 
                 'type' => 'id_proof',
                 'mandatory' => true],
                
                ['name' => 'Income Proof', 
                 'desc' => 'Last 6 months documents', 
                 'info' => "• Salary Slips (6 months)\n• Form 16\n• Income Tax Returns (2 years)\n• Bank Statements (6 months)\n• Business Proof (if applicable)", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'Employment Details', 
                 'desc' => 'Current employment proof', 
                 'info' => "• Employee ID Card\n• Appointment Letter\n• Business Registration (if self-employed)\n• Office Address Proof", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'Property Documents', 
                 'desc' => 'For secured loans only', 
                 'info' => "• Property Papers\n• Sale Deed\n• Previous Loan Documents\n• Property Insurance\n• Property Tax Receipts", 
                 'type' => 'document',
                 'mandatory' => false]
            ]
        ],
        [
            'name' => 'ATM & Debit Card Guide',
            'description' => 'Requirements for ATM/Debit card services',
            'type' => 'guide',
            'items' => [
                ['name' => 'Card Collection Requirements', 
                 'desc' => 'Documents needed to collect card', 
                 'info' => "• Account Passbook/Statement\n• Original ID Proof\n• Recent Photograph\n• Authorization Letter (if collecting for someone)", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'Activation Documents', 
                 'desc' => 'For card activation at branch', 
                 'info' => "• Original ID Proof\n• Account Details\n• Mobile Phone (for OTP)\n• Signature Verification", 
                 'type' => 'document',
                 'mandatory' => true],
                
                ['name' => 'International Activation', 
                 'desc' => 'For international usage', 
                 'info' => "• Passport Copy\n• Visa Copy (if applicable)\n• Travel Tickets/Itinerary\n• Foreign Exchange Declaration", 
                 'type' => 'document',
                 'mandatory' => false]
            ]
        ]
    ];

    // Insert categories and items
    $cat_stmt = $pdo->prepare("INSERT INTO checklist_categories (name, description, category_type) VALUES (?, ?, ?)");
    $item_stmt = $pdo->prepare("
        INSERT INTO checklist_items (category_id, item_name, description, is_mandatory, additional_info, item_type) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($categories as $cat) {
        $cat_stmt->execute([$cat['name'], $cat['description'], $cat['type']]);
        $category_id = $pdo->lastInsertId();
        echo "Added category: {$cat['name']}\n";

        foreach ($cat['items'] as $item) {
            $item_stmt->execute([
                $category_id,
                $item['name'],
                $item['desc'],
                $item['mandatory'],
                $item['info'],
                $item['type']
            ]);
            echo "Added item '{$item['name']}' to category '{$cat['name']}'\n";
        }
    }

    echo "\nSetup completed successfully!\n";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage() . "\n");
}
?>