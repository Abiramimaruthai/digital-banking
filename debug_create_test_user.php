<?php
require_once 'config.php';

try {
    // Create test user
    $password = password_hash('test123', PASSWORD_DEFAULT);
    $current_account = mt_rand(1000000000, 9999999999);
    $savings_account = mt_rand(1000000000, 9999999999);

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO customers (fullname, email, phone, password, account_number, balance, status) VALUES (?, ?, ?, ?, ?, 1000.00, 'active')");
    $stmt->execute(['Test User', 'test@example.com', '1234567890', $password, $current_account]);
    $customer_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO savings_accounts (customer_id, account_number, balance, interest_rate, status) VALUES (?, ?, 10000.00, 2.50, 'active')");
    $stmt->execute([$customer_id, $savings_account]);

    $pdo->commit();

    echo "Created test user:\n";
    echo "ID: $customer_id\n";
    echo "Email: test@example.com\n";
    echo "Password: test123\n";
    echo "Current account: $current_account\n";
    echo "Savings account: $savings_account\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo 'Error: ' . $e->getMessage();
}
