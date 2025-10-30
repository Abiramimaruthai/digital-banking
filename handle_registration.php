<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate inputs
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Basic validation
        if (empty($fullname) || empty($email) || empty($phone) || empty($password)) {
            throw new Exception("All fields are required");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        if ($password !== $confirm_password) {
            throw new Exception("Passwords do not match");
        }

        if (strlen($password) < 6) {
            throw new Exception("Password must be at least 6 characters long");
        }

        // Check if email exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Email already registered");
        }

        // Generate account number
        do {
            $account_number = mt_rand(1000000000, 9999999999);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE account_number = ?");
            $stmt->execute([$account_number]);
        } while ($stmt->fetchColumn() > 0);

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Begin transaction
        $pdo->beginTransaction();

        try {
            // Insert customer
            $stmt = $pdo->prepare("
                INSERT INTO customers (fullname, email, phone, password, account_number, balance) 
                VALUES (?, ?, ?, ?, ?, 0.00)
            ");
            
            $stmt->execute([
                $fullname,
                $email,
                $phone,
                $hashed_password,
                $account_number
            ]);

            // Commit transaction
            $pdo->commit();

            // Set success message in session
            $_SESSION['success'] = "Registration successful! Please login with your email and password.";
            
            // Redirect to login page
            header("Location: login.php?tab=customer");
            exit();

        } catch (Exception $e) {
            // Rollback transaction on error
            $pdo->rollBack();
            throw new Exception("Registration failed: " . $e->getMessage());
        }

    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        header("Location: register.php");
        exit();
    }
} else {
    header("Location: register.php");
    exit();
}
?>