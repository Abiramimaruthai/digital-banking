<?php
require_once 'config.php';
try {
    $stmt = $pdo->query("SELECT id, customer_id, status, generated_date FROM statements ORDER BY id DESC LIMIT 10");
    echo "Recent statements:\n";
    while ($row = $stmt->fetch()) {
        echo json_encode($row) . "\n";
    }

    $stmt = $pdo->query("SELECT DISTINCT status FROM statements");
    echo "\nUnique status values:\n";
    while ($row = $stmt->fetch()) {
        echo $row['status'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}