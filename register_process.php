<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate input fields
    if (empty($fullname) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        header('Location: register.php?error=empty_fields');
        exit();
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: register.php?error=invalid_email');
        exit();
    }

    // Validate password length
    if (strlen($password) < 8) {
        header('Location: register.php?error=password_short');
        exit();
    }

    // Validate passwords match
    if ($password !== $confirm_password) {
        header('Location: register.php?error=passwords_dont_match');
        exit();
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) {
        header('Location: register.php?error=email_exists');
        exit();
    }

    // Validate phone number format
    if (!preg_match("/^[0-9]{10}$/", $phone)) {
        header('Location: register.php?error=invalid_phone');
        exit();
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Generate account numbers (10 digits each)
    $current_account_number = mt_rand(1000000000, 9999999999);
    $savings_account_number = mt_rand(1000000000, 9999999999);

    try {
        // Begin transaction
        $pdo->beginTransaction();

        // Insert customer with initial balance of 1000
        $stmt = $pdo->prepare("INSERT INTO customers (fullname, email, phone, password, account_number, balance) VALUES (?, ?, ?, ?, ?, 1000.00)");
        $stmt->execute([$fullname, $email, $phone, $hashed_password, $current_account_number]);
        
        // Get the customer ID
        $customer_id = $pdo->lastInsertId();
        
        // Create savings account with initial balance of 10000
        $stmt = $pdo->prepare("INSERT INTO savings_accounts (customer_id, account_number, balance, interest_rate) VALUES (?, ?, 10000.00, 2.50)");
        $stmt->execute([$customer_id, $savings_account_number]);

        // Commit transaction
        $pdo->commit();

        header('Location: login.php?registration=success');
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        header('Location: register.php?error=registration_failed');
        exit();
    }
}
?>