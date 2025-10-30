<?php
require_once 'config.php';

echo "Checking statement files...\n";
echo "Current directory: " . __DIR__ . "\n";
echo "Private storage path: " . __DIR__ . '/private_storage' . "\n\n";

// Check if private_storage exists
if (!is_dir(__DIR__ . '/private_storage')) {
    echo "ERROR: private_storage directory does not exist!\n";
    exit(1);
}

// List all files in private_storage
echo "Files in private_storage:\n";
$files = glob(__DIR__ . '/private_storage/*');
foreach ($files as $file) {
    echo "- " . basename($file) . " (size: " . filesize($file) . " bytes)\n";
    echo "  readable: " . (is_readable($file) ? "YES" : "NO") . "\n";
}

// Check statements in database
echo "\nStatement records in database:\n";
$stmt = $pdo->query('SELECT id, customer_id, status, download_url FROM statements WHERE status = "ready"');
$statements = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($statements as $st) {
    echo "\nStatement ID: {$st['id']}\n";
    echo "Customer ID: {$st['customer_id']}\n";
    echo "Status: {$st['status']}\n";
    echo "Download URL: {$st['download_url']}\n";
    
    // Check if corresponding file exists
    $filepath = __DIR__ . '/private_storage/statement_' . $st['id'] . '.csv';
    echo "File exists: " . (file_exists($filepath) ? "YES" : "NO") . "\n";
    if (file_exists($filepath)) {
        echo "File size: " . filesize($filepath) . " bytes\n";
        echo "File permissions: " . substr(sprintf('%o', fileperms($filepath)), -4) . "\n";
        echo "Sample content (first line):\n";
        $f = fopen($filepath, 'r');
        if ($f) {
            echo "  " . fgets($f) . "\n";
            fclose($f);
        }
    }
}