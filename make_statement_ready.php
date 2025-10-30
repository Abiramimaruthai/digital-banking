<?php
require_once 'config.php';

if ($argc < 2) {
    echo "Usage: php make_statement_ready.php <customer_id>\n";
    exit(1);
}
$customer_id = (int)$argv[1];

try {
    // Find latest pending statement for this customer
    $stmt = $pdo->prepare('SELECT * FROM statements WHERE customer_id = ? AND status = "pending" ORDER BY id DESC LIMIT 1');
    $stmt->execute([$customer_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        echo "No pending statement found for customer_id={$customer_id}\n";
        exit(0);
    }

    $statementId = $row['id'];
    $filename = "statements/statement_{$statementId}.csv";

    // Ensure directory exists
    if (!is_dir(__DIR__ . '/statements')) {
        mkdir(__DIR__ . '/statements', 0755, true);
    }

    // Create a simple CSV with header and a sample row (in a real app you'd export actual transactions)
    $csvData = [
        ['Date', 'Type', 'Account', 'Amount', 'Description'],
        [date('Y-m-d'), 'Sample', $row['account_type'], '0.00', 'Sample statement generated for testing']
    ];

    $fp = fopen(__DIR__ . '/' . $filename, 'w');
    foreach ($csvData as $fields) {
        fputcsv($fp, $fields);
    }
    fclose($fp);

    // Update the statement record to ready and set download_url
    // Make the URL web-accessible. The app is served from /db/ under the web root.
    $downloadUrl = '/db/' . $filename; // public URL
    $upd = $pdo->prepare('UPDATE statements SET status = "ready", download_url = ? WHERE id = ?');
    $upd->execute([$downloadUrl, $statementId]);

    echo "Statement ID {$statementId} marked ready. File created at {$filename}\n";
} catch (PDOException $e) {
    echo "DB Error: " . $e->getMessage() . "\n";
    exit(1);
}
