<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database connection
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    try {
        // Basic validation
        if (empty($fullname) || empty($email) || empty($phone) || empty($password)) {
            throw new Exception("All fields are required");
        }

        // Check if passwords match
        if ($password !== $confirm_password) {
            throw new Exception("Passwords do not match");
        }

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception("Email already registered");
        }

        // Generate account number
        $account_number = rand(1000000000, 9999999999);

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insert new customer
        $sql = "INSERT INTO customers (fullname, email, phone, password, account_number, balance) 
                VALUES (?, ?, ?, ?, ?, 0.00)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$fullname, $email, $phone, $hashed_password, $account_number])) {
            // Registration successful
            header("Location: registration_success.php");
            exit();
        } else {
            throw new Exception("Registration failed");
        }

    } catch (Exception $e) {
        // Log the error for debugging
        error_log("Registration error: " . $e->getMessage());
        
        // Redirect back with error message
        header("Location: register.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    // If someone tries to access this file directly
    header("Location: register.php");
    exit();
}
?>