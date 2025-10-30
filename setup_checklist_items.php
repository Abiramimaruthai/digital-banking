<?php
require_once 'config.php';

try {
    // First, get category IDs
    $categories = [];
    $stmt = $pdo->query("SELECT id, name FROM checklist_categories");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $categories[$row['name']] = $row['id'];
    }

    // Define default items for each category
    $default_items = [
        'Account Creation' => [
            ['item_name' => 'Photo ID Proof', 'description' => 'Valid government-issued photo ID (Aadhaar/Passport/Driving License/Voter ID)', 'is_mandatory' => true],
            ['item_name' => 'Address Proof', 'description' => 'Recent utility bill/Rental agreement/Passport (not older than 3 months)', 'is_mandatory' => true],
            ['item_name' => 'Passport Size Photos', 'description' => 'Two recent passport size photographs', 'is_mandatory' => true],
            ['item_name' => 'PAN Card', 'description' => 'Original PAN card or PAN allotment letter', 'is_mandatory' => true],
            ['item_name' => 'Initial Deposit', 'description' => 'Minimum initial deposit amount as per account type', 'is_mandatory' => true],
            ['item_name' => 'Income Proof', 'description' => 'Salary slips or income tax returns (for salary/premium accounts)', 'is_mandatory' => false]
        ],
        'Aadhaar Seeding' => [
            ['item_name' => 'Aadhaar Card', 'description' => 'Original Aadhaar card', 'is_mandatory' => true],
            ['item_name' => 'Bank Passbook', 'description' => 'Original bank passbook or account statement', 'is_mandatory' => true],
            ['item_name' => 'Seeding Form', 'description' => 'Filled and signed Aadhaar seeding request form', 'is_mandatory' => true],
            ['item_name' => 'Mobile Number', 'description' => 'Mobile number registered with Aadhaar', 'is_mandatory' => true],
            ['item_name' => 'Email ID', 'description' => 'Valid email ID for updates', 'is_mandatory' => false]
        ],
        'Loan Application' => [
            ['item_name' => 'Identity Proof', 'description' => 'Valid government photo ID', 'is_mandatory' => true],
            ['item_name' => 'Income Proof', 'description' => 'Last 6 months salary slips/IT returns/Form 16', 'is_mandatory' => true],
            ['item_name' => 'Bank Statements', 'description' => 'Last 6 months bank statements', 'is_mandatory' => true],
            ['item_name' => 'Address Proof', 'description' => 'Current residence proof', 'is_mandatory' => true],
            ['item_name' => 'Employment Proof', 'description' => 'Employment ID/Offer letter/Contract', 'is_mandatory' => true],
            ['item_name' => 'Property Documents', 'description' => 'For secured loans - property documents/car documents', 'is_mandatory' => false],
            ['item_name' => 'Guarantor Details', 'description' => 'For unsecured loans - guarantor ID and address proof', 'is_mandatory' => false],
            ['item_name' => 'Business Proof', 'description' => 'For business loans - registration/license documents', 'is_mandatory' => false]
        ],
        'KYC Update' => [
            ['item_name' => 'Updated ID Proof', 'description' => 'Valid government photo ID with current details', 'is_mandatory' => true],
            ['item_name' => 'Current Address Proof', 'description' => 'Recent utility bill/rent agreement (not older than 3 months)', 'is_mandatory' => true],
            ['item_name' => 'Recent Photograph', 'description' => 'One recent passport size photograph', 'is_mandatory' => true],
            ['item_name' => 'KYC Update Form', 'description' => 'Filled and signed KYC update form', 'is_mandatory' => true],
            ['item_name' => 'PAN Card', 'description' => 'Copy of PAN card', 'is_mandatory' => true],
            ['item_name' => 'Old Bank Documents', 'description' => 'Previous bank documents/statements if available', 'is_mandatory' => false]
        ]
    ];

    // Insert items for each category
    $stmt = $pdo->prepare("
        INSERT INTO checklist_items (category_id, item_name, description, is_mandatory) 
        VALUES (?, ?, ?, ?)
    ");

    foreach ($default_items as $category_name => $items) {
        if (isset($categories[$category_name])) {
            $category_id = $categories[$category_name];
            foreach ($items as $item) {
                try {
                    $stmt->execute([
                        $category_id,
                        $item['item_name'],
                        $item['description'],
                        $item['is_mandatory']
                    ]);
                    echo "Added item '{$item['item_name']}' to category '$category_name'\n";
                } catch (PDOException $e) {
                    if ($e->getCode() != 23000) { // Ignore duplicate entry errors
                        throw $e;
                    }
                }
            }
        }
    }

    echo "\nAll default checklist items have been added successfully!\n";

} catch (PDOException $e) {
    die("Error adding default checklist items: " . $e->getMessage());
}
?>