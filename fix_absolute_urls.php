<?php
require_once 'config.php';

try {
    // Update all statement URLs to be absolute paths
    $stmt = $pdo->query("SELECT id, download_url FROM statements WHERE status = 'ready'");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = 0;

    foreach ($rows as $row) {
        // Make URL absolute from web root
        $newUrl = '/db/download_statement.php?id=' . $row['id'];
        
        $upd = $pdo->prepare('UPDATE statements SET download_url = ? WHERE id = ?');
        $upd->execute([$newUrl, $row['id']]);
        
        echo "Updated statement {$row['id']} URL to: {$newUrl}\n";
        $count++;
    }
    
    echo "\nDone. Updated {$count} statement records.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}