<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = $_POST['user_type'];
    
    // Validate empty fields
    if (($user_type === 'admin' && (empty($_POST['username']) || empty($_POST['password']))) ||
        ($user_type === 'customer' && (empty($_POST['email']) || empty($_POST['password'])))) {
        header('Location: login.php?error=empty_fields');
        exit();
    }

    if ($user_type === 'admin') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['user_id'] = $admin['id'];
            $_SESSION['user_type'] = 'admin';
            header('Location: admin/dashboard.php');
            exit();
        }
    } else {
        $email = $_POST['email'];
        $password = $_POST['password'];

        $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
        $stmt->execute([$email]);
        $customer = $stmt->fetch();

        if ($customer && password_verify($password, $customer['password'])) {
            $_SESSION['user_id'] = $customer['id'];
            $_SESSION['user_type'] = 'customer';
            $_SESSION['account_number'] = $customer['account_number'];
            $_SESSION['fullname'] = $customer['fullname'];
            header('Location: customer/dashboard.php');
            exit();
        }
    }
    
    // If login fails
    if ($user_type === 'admin') {
        header('Location: login.php?error=invalid_admin');
    } else {
        header('Location: login.php?error=invalid_credentials');
    }
    exit();
}
?>