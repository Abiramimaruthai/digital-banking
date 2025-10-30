<?php
require_once 'config.php';

try {
    $stmt = $pdo->query("SHOW INDEX FROM transactions WHERE Key_name = 'reference_number'");
    $index = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($index) {
        $pdo->exec("ALTER TABLE transactions DROP INDEX reference_number");
        echo "Dropped index reference_number\n";
    } else {
        echo "Index reference_number not found\n";
    }
} catch (PDOException $e) {
    echo "Error dropping index: " . $e->getMessage() . "\n";
}
