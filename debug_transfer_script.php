<?php
require_once 'config.php';

$from_user = $argv[1] ?? '1';
$to_account_number = $argv[2] ?? '';
$from_account = $argv[3] ?? 'current';
$amount = $argv[4] ?? 50.00;

try {
    $pdo->beginTransaction();

    // get source balance
    if ($from_account === 'current') {
        $stmt = $pdo->prepare("SELECT balance FROM customers WHERE id = ?");
        $stmt->execute([$from_user]);
        $source_balance = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT balance FROM savings_accounts WHERE customer_id = ?");
        $stmt->execute([$from_user]);
        $source_balance = $stmt->fetchColumn();
    }

    echo "Source balance: $source_balance\n";
    if ($source_balance < $amount) throw new Exception('insufficient_funds');

    // debit source
    if ($from_account === 'current') {
        $stmt = $pdo->prepare("UPDATE customers SET balance = balance - ? WHERE id = ? AND balance >= ?");
        $stmt->execute([$amount, $from_user, $amount]);
    } else {
        $stmt = $pdo->prepare("UPDATE savings_accounts SET balance = balance - ? WHERE customer_id = ? AND balance >= ?");
        $stmt->execute([$amount, $from_user, $amount]);
    }
    if ($stmt->rowCount() === 0) throw new Exception('debit_failed');

    // decide recipient
    if ($to_account_number) {
        // resolve
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE account_number = ?");
        $stmt->execute([$to_account_number]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r) {
            $recipient_id = $r['id'];
            $recipient_type = 'current';
        } else {
            $stmt = $pdo->prepare("SELECT customer_id FROM savings_accounts WHERE account_number = ?");
            $stmt->execute([$to_account_number]);
            $sr = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($sr) {
                $recipient_id = $sr['customer_id'];
                $recipient_type = 'savings';
            } else throw new Exception('recipient_not_found');
        }
    } else {
        $recipient_id = $from_user;
        $recipient_type = ($from_account === 'current' ? 'savings' : 'current');
    }

    // credit recipient
    if ($recipient_type === 'current') {
        $stmt = $pdo->prepare("UPDATE customers SET balance = balance + ? WHERE id = ?");
        $stmt->execute([$amount, $recipient_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE savings_accounts SET balance = balance + ? WHERE customer_id = ?");
        $stmt->execute([$amount, $recipient_id]);
    }
    if ($stmt->rowCount() === 0) throw new Exception('credit_failed');

    // record transactions
    $ref = 'DBG' . date('YmdHis') . rand(100,999);
    $withdraw_desc = 'Debug transfer';
    $deposit_desc = 'Debug transfer';

    $stmt = $pdo->prepare("INSERT INTO transactions (customer_id, account_type, type, amount, description, reference_number, balance_after, status) VALUES (?, ?, 'withdrawal', ?, ?, ?, ?, 'completed')");
    // fetch new source balance
    if ($from_account === 'current') {
        $stmt2 = $pdo->prepare('SELECT balance FROM customers WHERE id = ?'); $stmt2->execute([$from_user]); $bal_after = $stmt2->fetchColumn();
    } else { $stmt2 = $pdo->prepare('SELECT balance FROM savings_accounts WHERE customer_id = ?'); $stmt2->execute([$from_user]); $bal_after = $stmt2->fetchColumn(); }
    $stmt->execute([$from_user, $from_account, $amount, $withdraw_desc, $ref, $bal_after]);

    $stmt = $pdo->prepare("INSERT INTO transactions (customer_id, account_type, type, amount, description, reference_number, balance_after, status) VALUES (?, ?, 'deposit', ?, ?, ?, ?, 'completed')");
    if ($recipient_type === 'current') { $stmt2 = $pdo->prepare('SELECT balance FROM customers WHERE id = ?'); $stmt2->execute([$recipient_id]); $rbal_after = $stmt2->fetchColumn(); } else { $stmt2 = $pdo->prepare('SELECT balance FROM savings_accounts WHERE customer_id = ?'); $stmt2->execute([$recipient_id]); $rbal_after = $stmt2->fetchColumn(); }
    $stmt->execute([$recipient_id, $recipient_type, $amount, $deposit_desc, $ref, $rbal_after]);

    $pdo->commit();
    echo "Transfer debug successful. Ref: $ref\n";
    echo "Source after: $bal_after, Recipient after: $rbal_after\n";
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Error: " . $e->getMessage() . "\n";
}
