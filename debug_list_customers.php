<?php
require_once 'config.php';

try {
    $stmt = $pdo->query('SELECT id, fullname, email, balance FROM customers');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
