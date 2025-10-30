<?php
require_once 'config.php';

try {
    // Get all statements
    $stmt = $pdo->query('SELECT * FROM statements WHERE status = "ready"');
    $statements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($statements)) {
        die("No statements found to process\n");
    }

    echo "Found " . count($statements) . " statements to process\n";

    foreach ($statements as $statement) {
        $statementId = $statement['customer_id'];
        echo "\nProcessing statement #{$statement['id']}...\n";

        // Get customer info
        $custStmt = $pdo->prepare('SELECT fullname, account_number FROM customers WHERE id = ?');
        $custStmt->execute([$statement['customer_id']]);
        $customer = $custStmt->fetch();

        if (!$customer) {
            echo "Warning: Customer not found for statement #{$statement['id']}, skipping...\n";
            continue;
        }

        // Get transactions
        $txStmt = $pdo->prepare('SELECT * FROM transactions 
            WHERE customer_id = ? AND account_type = ? 
            AND created_at BETWEEN ? AND ? 
            ORDER BY created_at ASC');
        $txStmt->execute([
            $statement['customer_id'],
            $statement['account_type'],
            $statement['start_date'] . ' 00:00:00',
            $statement['end_date'] . ' 23:59:59'
        ]);
        $transactions = $txStmt->fetchAll();

        // Generate HTML content
        ob_start();
        include 'customer/statement_template.php';
        $content = ob_get_clean();

        // Ensure private_storage directory exists
        $storageDir = __DIR__ . '/private_storage';
        if (!file_exists($storageDir)) {
            mkdir($storageDir, 0755, true);
        }

        // Save to file
        $filepath = $storageDir . '/statement_' . $statement['id'] . '.html';
        if (file_put_contents($filepath, $content) === false) {
            echo "Error: Failed to write statement file for #{$statement['id']}\n";
            continue;
        }

        echo "Successfully generated HTML statement #{$statement['id']}\n";
        echo "File saved to: $filepath\n";
    }

    echo "\nAll statements have been processed!\n";

} catch (Exception $e) {
    die("Error: " . $e->getMessage() . "\n");
}
?>