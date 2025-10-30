<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['user_type']) && $_POST['user_type'] === 'admin') {
        try {
            // Get input values
            $username = isset($_POST['username']) ? trim($_POST['username']) : '';
            $password = isset($_POST['password']) ? $_POST['password'] : '';

            // Validate input
            if (empty($username) || empty($password)) {
                throw new Exception("Please enter both username and password");
            }

            // Debug log
            error_log("Admin login attempt - Username: " . $username);

            // Check if admin exists
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if (!$admin) {
                error_log("Admin login failed - Username not found: " . $username);
                throw new Exception("Invalid username or password");
            }

            // Verify password
            if (password_verify($password, $admin['password'])) {
                // Success - Set session variables
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['user_type'] = 'admin';
                $_SESSION['username'] = $admin['username'];
                
                error_log("Admin login successful - Username: " . $username);
                
                // Redirect to admin dashboard
                header('Location: admin/dashboard.php');
                exit();
            } else {
                error_log("Admin login failed - Invalid password for username: " . $username);
                throw new Exception("Invalid username or password");
            }
        } catch (Exception $e) {
            error_log("Admin login error: " . $e->getMessage());
            header("Location: login.php?tab=admin&error=" . urlencode($e->getMessage()));
            exit();
        }
    } else {
        header("Location: login.php?tab=admin&error=Invalid request");
        exit();
    }
} else {
    header("Location: login.php?tab=admin");
    exit();
}
?>