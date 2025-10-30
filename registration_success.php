<?php
session_start();

// Clear any existing messages
session_unset();

// Set success message
$_SESSION['message'] = "Registration successful! Please login with your email and password.";
$_SESSION['message_type'] = "success";

// Redirect to login page with customer tab
header("Location: login.php?tab=customer");
exit();
?>