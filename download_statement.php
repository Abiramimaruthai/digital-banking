<?php
session_start();
require_once 'config.php';

// Debug logging
error_log("Download request - Session: " . json_encode($_SESSION));
error_log("GET params: " . json_encode($_GET));

// Only allow logged in customers
if (!isset($_SESSION['user_id'])) {
    error_log("Download failed: No user_id in session");
    http_response_code(403);
    exit('Access denied - Not logged in');
}

if ($_SESSION['user_type'] !== 'customer') {
    error_log("Download failed: Wrong user type: " . $_SESSION['user_type']);
    http_response_code(403);
    exit('Access denied - Not a customer');
}

if (empty($_GET['id'])) {
    error_log("Download failed: No statement ID provided");
    http_response_code(400);
    exit('Missing statement ID');
}

$statementId = (int)$_GET['id'];
$customerId = (int)$_SESSION['user_id'];

error_log("Processing download - Statement ID: $statementId, Customer ID: $customerId");

try {
    // Fetch statement and verify ownership
    $stmt = $pdo->prepare('SELECT * FROM statements WHERE id = ? AND customer_id = ? AND status = "ready"');
    $stmt->execute([$statementId, $customerId]);
    $statement = $stmt->fetch();
    error_log("Statement query result: " . ($statement ? json_encode($statement) : "not found"));

    if (!$statement) {
        error_log("Download failed: Statement not found or not authorized for customer");
        http_response_code(404);
        exit('Statement not found or not authorized');
    }

    // Build the local file path (now under private_storage)
    $filename = "statement_{$statementId}.html";
    $filepath = __DIR__ . '/private_storage/' . $filename;
    error_log("Attempting to read file: $filepath");
    error_log("File exists check: " . (file_exists($filepath) ? "YES" : "NO"));
    error_log("Directory listing of private_storage:");
    foreach (glob(__DIR__ . '/private_storage/*') as $file) {
        error_log("  - " . basename($file));
    }

    if (!file_exists($filepath)) {
        error_log("Statement file missing: {$filepath}");
        http_response_code(404);
        exit('Statement file not found');
    }
    
    error_log("File found and authorized. Preparing to send...");

    // Send appropriate headers
    error_log("Setting headers for download...");
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private');
    header('Pragma: private');
    header('Expires: 0');

    error_log("Reading file contents...");
    $filesize = filesize($filepath);
    error_log("File size: " . $filesize . " bytes");

    // Output file contents
    $contents = file_get_contents($filepath);
    if ($contents === false) {
        error_log("Failed to read file contents!");
        http_response_code(500);
        exit('Error reading file contents');
    }

    error_log("Sending file to browser...");
    echo $contents;
    error_log("File sent successfully!");
    exit();

} catch (Exception $e) {
    $errorMsg = 'Statement download error: ' . $e->getMessage();
    error_log($errorMsg);
    error_log("Stack trace: " . $e->getTraceAsString());
    http_response_code(500);
    exit('Error processing download: ' . $errorMsg);
}