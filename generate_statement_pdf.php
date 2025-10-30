<?php
session_start();
require_once 'config.php';
require_once __DIR__ . '/vendor/autoload.php';  // For TCPDF

use TCPDF;

// Only allow logged in customers
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    http_response_code(403);
    exit('Access denied');
}

if (empty($_GET['id'])) {
    http_response_code(400);
    exit('Missing statement ID');
}

$statementId = (int)$_GET['id'];
$customerId = (int)$_SESSION['user_id'];

try {
    // Fetch statement and verify ownership
    $stmt = $pdo->prepare('SELECT s.*, c.fullname, c.account_number FROM statements s 
        JOIN customers c ON s.customer_id = c.id 
        WHERE s.id = ? AND s.customer_id = ? AND s.status = "ready"');
    $stmt->execute([$statementId, $customerId]);
    $statement = $stmt->fetch();

    if (!$statement) {
        http_response_code(404);
        exit('Statement not found or not authorized');
    }

    // Fetch transactions for the period
    $txStmt = $pdo->prepare('SELECT * FROM transactions 
        WHERE customer_id = ? AND account_type = ? 
        AND created_at BETWEEN ? AND ? 
        ORDER BY created_at ASC');
    $txStmt->execute([
        $customerId,
        $statement['account_type'],
        $statement['start_date'] . ' 00:00:00',
        $statement['end_date'] . ' 23:59:59'
    ]);
    $transactions = $txStmt->fetchAll();

    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

    // Set document information
    $pdf->SetCreator('Digital Banking System');
    $pdf->SetAuthor('Digital Bank');
    $pdf->SetTitle('Account Statement');

    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);

    // Add a page
    $pdf->AddPage();

    // Set font
    $pdf->SetFont('helvetica', '', 10);

    // Bank Logo & Header (you can add a real logo image here)
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->Cell(0, 10, 'DIGITAL BANK', 0, 1, 'C');
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'Statement of Account', 0, 1, 'C');
    $pdf->Ln(5);

    // Customer Information
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 10, 'Account Information', 0, 1, 'L');
    
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(40, 6, 'Customer Name:', 0);
    $pdf->Cell(0, 6, $statement['fullname'], 0, 1);
    
    $pdf->Cell(40, 6, 'Account Number:', 0);
    $pdf->Cell(0, 6, $statement['account_number'], 0, 1);
    
    $pdf->Cell(40, 6, 'Account Type:', 0);
    $pdf->Cell(0, 6, ucfirst($statement['account_type']), 0, 1);
    
    $pdf->Cell(40, 6, 'Statement Period:', 0);
    $pdf->Cell(0, 6, $statement['start_date'] . ' to ' . $statement['end_date'], 0, 1);
    $pdf->Ln(5);

    // Transactions Table Header
    $pdf->SetFont('helvetica', 'B', 10);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(35, 7, 'Date', 1, 0, 'C', true);
    $pdf->Cell(25, 7, 'Type', 1, 0, 'C', true);
    $pdf->Cell(60, 7, 'Description', 1, 0, 'C', true);
    $pdf->Cell(30, 7, 'Reference', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Amount', 1, 1, 'C', true);

    // Transactions
    $pdf->SetFont('helvetica', '', 9);
    if (empty($transactions)) {
        $pdf->Cell(190, 10, 'No transactions during this period', 1, 1, 'C');
    } else {
        foreach ($transactions as $tx) {
            $date = date('d M Y', strtotime($tx['created_at']));
            $amount = '₹' . number_format($tx['amount'], 2);
            if (in_array($tx['type'], ['withdrawal', 'transfer_out'])) {
                $amount = '- ' . $amount;
            } else {
                $amount = '+ ' . $amount;
            }

            $pdf->Cell(35, 7, $date, 1);
            $pdf->Cell(25, 7, ucfirst($tx['type']), 1);
            $pdf->Cell(60, 7, $tx['description'], 1);
            $pdf->Cell(30, 7, $tx['reference_number'], 1);
            $pdf->Cell(40, 7, $amount, 1, 1, 'R');
        }
    }

    // Final Balance (if available)
    if (isset($transactions[count($transactions)-1]['balance_after'])) {
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(150, 7, 'Closing Balance:', 0);
        $pdf->Cell(40, 7, '₹' . number_format($transactions[count($transactions)-1]['balance_after'], 2), 0, 1, 'R');
    }

    // Footer
    $pdf->Ln(10);
    $pdf->SetFont('helvetica', 'I', 8);
    $pdf->Cell(0, 5, 'This is a computer generated statement and does not require a signature.', 0, 1, 'C');
    $pdf->Cell(0, 5, 'If you have any questions about this statement, please contact our customer service.', 0, 1, 'C');

    // Output PDF
    $pdf->Output('Statement_' . $statement['account_type'] . '_' . date('Y-m-d') . '.pdf', 'D');
    exit();

} catch (Exception $e) {
    error_log('Statement generation error: ' . $e->getMessage());
    http_response_code(500);
    exit('Error generating statement');
}