<?php
require_once 'config.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    echo "DESCRIBE statements:\n";
    $stmt = $pdo->query('DESCRIBE statements');
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $col) {
        echo "- {$col['Field']} ({$col['Type']})\n";
    }

    echo "\nRows in statements table:\n";
    $stmt = $pdo->query('SELECT * FROM statements ORDER BY id DESC LIMIT 50');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        echo "(no rows)\n";
    } else {
        foreach ($rows as $r) {
            echo "ID: " . $r['id'] . " | customer_id: " . $r['customer_id'] . " | account_type: " . $r['account_type'] . " | start: " . $r['start_date'] . " | end: " . $r['end_date'] . " | status: " . ($r['status'] ?? '') . " | download_url: " . ($r['download_url'] ?? '') . " | generated_date: " . ($r['generated_date'] ?? $r['created_at'] ?? '') . "\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
