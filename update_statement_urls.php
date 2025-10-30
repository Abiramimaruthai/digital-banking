<?php
require_once 'config.php';

try {
    // Update all ready statements to use the secure download endpoint
    $stmt = $pdo->query("SELECT id, download_url FROM statements WHERE status = 'ready'");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $count = 0;

    foreach ($rows as $row) {
        // Update to new download URL format
        $newUrl = 'download_statement.php?id=' . $row['id'];
        
        $upd = $pdo->prepare('UPDATE statements SET download_url = ? WHERE id = ?');
        $upd->execute([$newUrl, $row['id']]);
        
        // Also ensure file exists in private_storage
        $oldPath = __DIR__ . '/' . ltrim(str_replace('/db/', '', $row['download_url']), '/');
        $newPath = __DIR__ . '/private_storage/statement_' . $row['id'] . '.csv';
        
        if (file_exists($oldPath)) {
            // Move file to private storage if it exists
            rename($oldPath, $newPath);
            echo "Moved file from {$oldPath} to {$newPath}\n";
        }
        
        $count++;
        echo "Updated statement {$row['id']} -> {$newUrl}\n";
    }
    
    echo "\nDone. Updated {$count} statement records.\n";
    
    // Remove old statements directory if empty
    if (is_dir(__DIR__ . '/statements')) {
        $files = glob(__DIR__ . '/statements/*');
        if (empty($files)) {
            rmdir(__DIR__ . '/statements');
            echo "Removed empty statements directory.\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}