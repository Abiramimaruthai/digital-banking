<?php
require_once 'config.php';

try {
    // Update all ready statements to use the new generator URL
    $stmt = $pdo->query("SELECT id FROM statements WHERE status = 'ready'");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = 0;

    foreach ($rows as $row) {
        $newUrl = 'generate_statement.php?id=' . $row['id'];
        
        $upd = $pdo->prepare('UPDATE statements SET download_url = ? WHERE id = ?');
        $upd->execute([$newUrl, $row['id']]);
        
        echo "Updated statement {$row['id']} to use new generator URL\n";
        $count++;
    }
    
    echo "\nDone. Updated {$count} statement records.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}