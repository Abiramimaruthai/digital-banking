<?php
require_once 'config.php';

// Statement ID to fix
$statementId = 5;

try {
    // Check statement status
    $stmt = $pdo->prepare('SELECT * FROM statements WHERE id = ?');
    $stmt->execute([$statementId]);
    $statement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$statement) {
        die("Statement #$statementId not found in database\n");
    }

    // Get customer info
    $custStmt = $pdo->prepare('SELECT fullname, account_number FROM customers WHERE id = ?');
    $custStmt->execute([$statement['customer_id']]);
    $customer = $custStmt->fetch();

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
    $filepath = $storageDir . '/statement_' . $statementId . '.html';
    if (file_put_contents($filepath, $content) === false) {
        die("Failed to write statement file\n");
    }

    // Update statement status
    $stmt = $pdo->prepare('UPDATE statements SET status = "ready" WHERE id = ?');
    $stmt->execute([$statementId]);

    echo "Statement #$statementId has been successfully regenerated as HTML\n";
    echo "File saved to: $filepath\n";

} catch (Exception $e) {
    die("Error: " . $e->getMessage() . "\n");
}
?>