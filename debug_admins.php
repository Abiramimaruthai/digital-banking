<?php
require_once 'config.php';
header('Content-Type: text/plain; charset=utf-8');
try {
    $stmt = $pdo->query('SELECT id, username, password, created_at FROM admins');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        echo "(no admins found)\n";
    } else {
        echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
