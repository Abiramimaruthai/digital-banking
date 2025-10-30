<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = $_POST['user_type'] ?? '';

    // Log login attempt
    error_log("Login attempt: user_type={$user_type}, ip=" . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));

    try {
        if ($user_type === 'admin') {
            $username = $_POST['username'];
            $password = $_POST['password'];

            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($password, $admin['password'])) {
                // Successful admin login
                session_regenerate_id(true);
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['user_type'] = 'admin';
                $_SESSION['username'] = $admin['username'];
                error_log("Login success: admin id={$admin['id']}");
                header('Location: admin/dashboard.php');
                exit();
            } else {
                $_SESSION['error'] = 'Invalid username or password';
                header('Location: login.php?tab=admin');
                exit();
            }
        } else {
            $email = $_POST['email'];
            $password = $_POST['password'];

            $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
            $stmt->execute([$email]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($customer && password_verify($password, $customer['password'])) {
                // Successful customer login
                session_regenerate_id(true);
                $_SESSION['user_id'] = $customer['id'];
                $_SESSION['user_type'] = 'customer';
                $_SESSION['email'] = $customer['email'];
                $_SESSION['fullname'] = $customer['fullname'];
                error_log("Login success: customer id={$customer['id']}, email={$customer['email']}");
                header('Location: customer/dashboard.php');
                exit();
            } else {
                $_SESSION['error'] = 'Invalid email or password';
                header('Location: login.php?tab=customer');
                exit();
            }
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = 'Login failed. Please try again.';
        // Log error and show generic message
        error_log("Login error: " . $e->getMessage());
        header('Location: ' . ($user_type === 'admin' ? 'admin_login.php' : 'customer_login.php') . '?error=1');
        exit();
    }
}

// If someone tries to access this file directly without POST
header('Location: index.html');
exit();
?>