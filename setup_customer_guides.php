<?php
require_once 'config.php';

try {
    // Drop existing tables
    $pdo->exec("DROP TABLE IF EXISTS checklist_feedback");
    $pdo->exec("DROP TABLE IF EXISTS checklist_items");
    $pdo->exec("DROP TABLE IF EXISTS checklist_categories");

    // Create tables (same structure as before)
    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        description TEXT,
        category_type ENUM('document', 'guide') DEFAULT 'document',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS checklist_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category_id INT NOT NULL,
        item_name VARCHAR(255) NOT NULL,
        description TEXT,
        is_mandatory BOOLEAN DEFAULT TRUE,
        additional_info TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (category_id) REFERENCES checklist_categories(id) ON DELETE CASCADE
    )");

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

    // Define customer-focused categories and items
    $categories = [
        // Document Requirements
        ['name' => 'New Account Opening Guide', 
         'description' => 'Complete guide for opening your first bank account',
         'type' => 'guide',
         'items' => [
            ['name' => 'Step 1: Gather Your Documents', 
             'desc' => 'Documents you need to bring', 
             'info' => '• Valid Photo ID (Aadhaar/PAN/Passport/Driving License)\n• Proof of Address (Recent utility bill/rent agreement)\n• Two passport size photographs\n• PAN Card or Form 60\n• Initial deposit money (minimum ₹1000)',
             'mandatory' => true],
            ['name' => 'Step 2: Fill Required Forms', 
             'desc' => 'Forms you need to complete', 
             'info' => '• Account Opening Form\n• KYC Form\n• Nomination Form\n• Specimen Signature Card',
             'mandatory' => true],
            ['name' => 'Step 3: Choose Account Type', 
             'desc' => 'Select your account type', 
             'info' => '• Savings Account (for personal use)\n• Current Account (for business)\n• Salary Account (if employed)\n• Student Account (special benefits for students)',
             'mandatory' => true]
         ]
        ],
        
        ['name' => 'Digital Banking Setup Guide', 
         'description' => 'How to set up and use digital banking services',
         'type' => 'guide',
         'items' => [
            ['name' => 'Internet Banking Registration', 
             'desc' => 'Steps to register for internet banking', 
             'info' => '• Visit branch with ID proof\n• Get your Customer ID\n• Register on the website\n• Set up secure password\n• Enable two-factor authentication',
             'mandatory' => false],
            ['name' => 'Mobile Banking Setup', 
             'desc' => 'Setting up mobile banking app', 
             'info' => '• Download official bank app\n• Register with account number\n• Verify with OTP\n• Set up MPIN\n• Enable biometric login if available',
             'mandatory' => false],
            ['name' => 'UPI Activation', 
             'desc' => 'Activate UPI payments', 
             'info' => '• Link your bank account\n• Create UPI PIN\n• Verify your mobile number\n• Start making instant transfers',
             'mandatory' => false]
         ]
        ],

        ['name' => 'Loan Application Process', 
         'description' => 'Step-by-step guide for applying for a loan',
         'type' => 'guide',
         'items' => [
            ['name' => 'Required Documents', 
             'desc' => 'Essential documents for loan application', 
             'info' => '• Identity Proof\n• Address Proof\n• Income Proof (6 months salary slips)\n• 6 months bank statements\n• PAN Card\n• Employment ID/Business proof',
             'mandatory' => true],
            ['name' => 'Financial Requirements', 
             'desc' => 'Financial criteria to be eligible', 
             'info' => '• Minimum monthly income: ₹20,000\n• Good credit score (700+)\n• No loan defaults\n• Regular salary credits\n• Minimum 1 year employment',
             'mandatory' => true],
            ['name' => 'Property Documents', 
             'desc' => 'For secured loans only', 
             'info' => '• Property ownership papers\n• Tax receipts\n• Insurance documents\n• Previous loan documents if any\n• Property valuation report',
             'mandatory' => false]
         ]
        ],

        ['name' => 'ATM & Debit Card Guide', 
         'description' => 'Everything about your ATM/Debit card',
         'type' => 'guide',
         'items' => [
            ['name' => 'Card Activation', 
             'desc' => 'How to activate your new card', 
             'info' => '• Visit nearest ATM\n• Insert card and enter default PIN\n• Change PIN to new number\n• Keep PIN confidential\n• Sign the back of your card',
             'mandatory' => true],
            ['name' => 'Card Safety Tips', 
             'desc' => 'Important security measures', 
             'info' => '• Never share PIN/CVV\n• Monitor transactions regularly\n• Enable SMS alerts\n• Use at secure ATMs only\n• Report loss immediately',
             'mandatory' => true],
            ['name' => 'International Usage', 
             'desc' => 'Using card abroad', 
             'info' => '• Inform bank before travel\n• Check international limits\n• Note emergency numbers\n• Understand foreign charges\n• Enable international usage',
             'mandatory' => false]
         ]
        ]
    ];

    // Insert categories and items
    $cat_stmt = $pdo->prepare("INSERT INTO checklist_categories (name, description, category_type) VALUES (?, ?, ?)");
    $item_stmt = $pdo->prepare("
        INSERT INTO checklist_items (category_id, item_name, description, is_mandatory, additional_info) 
        VALUES (?, ?, ?, ?, ?)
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
                $item['info']
            ]);
            echo "Added item '{$item['name']}' to category '{$cat['name']}'\n";
        }
    }

    echo "\nSetup completed successfully!\n";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage() . "\n");
}
?>