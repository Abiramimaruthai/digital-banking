<?php
require_once 'config.php';
$acct = $argv[1] ?? '';
if (!$acct) { echo "Usage: php debug_lookup_account.php <10digit_account>\n"; exit(1); }
if (!preg_match('/^\d{10}$/', $acct)) { echo "Invalid account format\n"; exit(1); }

$stmt = $pdo->prepare("SELECT id, fullname FROM customers WHERE account_number = ?");
$stmt->execute([$acct]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if ($row) {
    echo "Found customer current account: id={$row['id']}, fullname={$row['fullname']}\n";
    exit(0);
}

$stmt = $pdo->prepare("SELECT customer_id FROM savings_accounts WHERE account_number = ?");
$stmt->execute([$acct]);
$srow = $stmt->fetch(PDO::FETCH_ASSOC);
if ($srow) {
    $stmt = $pdo->prepare("SELECT fullname FROM customers WHERE id = ?");
    $stmt->execute([$srow['customer_id']]);
    $crow = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Found customer savings account: id={$srow['customer_id']}, fullname={$crow['fullname']}\n";
    exit(0);
}

echo "Account not found\n";
