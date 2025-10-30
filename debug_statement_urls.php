<?php
require_once 'config.php';

try {
    $stmt = $pdo->query('SELECT id, customer_id, status, download_url FROM statements');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Statement Records:\n==================\n";
    foreach ($rows as $row) {
        echo "ID: " . $row['id'] . "\n";
        echo "Customer ID: " . $row['customer_id'] . "\n";
        echo "Status: " . $row['status'] . "\n";
        echo "Download URL: " . ($row['download_url'] ?? 'null') . "\n";
        echo "==================\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}