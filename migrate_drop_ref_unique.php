<?php
require_once 'config.php';
try {
    // Find index on reference_number
    $stmt = $pdo->query("SHOW INDEX FROM transactions WHERE Column_name = 'reference_number'");
    $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($indexes) === 0) {
        echo "No index on reference_number found\n";
        exit(0);
    }

    // Determine index name
    $indexName = $indexes[0]['Key_name'];
    echo "Found index: $indexName\n";

    $pdo->exec("ALTER TABLE transactions DROP INDEX `" . $indexName . "`");
    echo "Dropped index $indexName\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
