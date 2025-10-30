<?php
require_once 'config.php';

$username = 'admin';
$newPassword = 'admin123';
$hash = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE username = ?");
    $stmt->execute([$hash, $username]);
    if ($stmt->rowCount() > 0) {
        echo "Admin password for '{$username}' updated to '{$newPassword}'.\n";
    } else {
        echo "No admin updated (username may not exist).\n";
    }
    
    // Optionally, output current admin row
    $stmt = $pdo->prepare("SELECT id, username, created_at FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Current admin record: " . json_encode($row) . "\n";
} catch (Exception $e) {
    echo "Error updating admin password: " . $e->getMessage() . "\n";
}
