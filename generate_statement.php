<?php
session_start();
require_once 'config.php';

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

    // Set headers for download
    header('Content-Type: text/html');
    header('Content-Disposition: attachment; filename="Statement_' . $statement['account_type'] . '_' . date('Y-m-d') . '.html"');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bank Statement</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .bank-name {
            font-size: 24px;
            font-weight: bold;
            color: #9c27b0;
            margin-bottom: 5px;
        }
        .statement-title {
            font-size: 16px;
            color: #666;
        }
        .customer-info {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            padding: 15px;
            background: #f9f9f9;
        }
        .info-row {
            margin-bottom: 8px;
        }
        .label {
            font-weight: bold;
            width: 150px;
            display: inline-block;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th {
            background: #9c27b0;
            color: white;
            padding: 10px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        .amount {
            text-align: right;
        }
        .positive {
            color: #4caf50;
        }
        .negative {
            color: #f44336;
        }
        .total-row {
            font-weight: bold;
            background: #f5f5f5;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            font-size: 12px;
            color: #666;
        }
        @media print {
            body {
                padding: 0;
            }
            .customer-info {
                border-color: #999;
            }
            th {
                background: #666 !important;
                color: white !important;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="bank-name">DIGITAL BANK</div>
        <div class="statement-title">Statement of Account</div>
    </div>

    <div class="customer-info">
        <div class="info-row">
            <span class="label">Customer Name:</span>
            <?php echo htmlspecialchars($statement['fullname']); ?>
        </div>
        <div class="info-row">
            <span class="label">Account Number:</span>
            <?php echo htmlspecialchars($statement['account_number']); ?>
        </div>
        <div class="info-row">
            <span class="label">Account Type:</span>
            <?php echo htmlspecialchars(ucfirst($statement['account_type'])); ?>
        </div>
        <div class="info-row">
            <span class="label">Statement Period:</span>
            <?php echo htmlspecialchars($statement['start_date'] . ' to ' . $statement['end_date']); ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Description</th>
                <th>Reference</th>
                <th>Amount</th>
                <th>Balance</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($transactions)): ?>
                <tr>
                    <td colspan="6" style="text-align: center;">No transactions during this period</td>
                </tr>
            <?php else: ?>
                <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($tx['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($tx['type'])); ?></td>
                        <td><?php echo htmlspecialchars($tx['description']); ?></td>
                        <td><?php echo htmlspecialchars($tx['reference_number']); ?></td>
                        <td class="amount <?php echo in_array($tx['type'], ['deposit', 'transfer_in']) ? 'positive' : 'negative'; ?>">
                            <?php echo in_array($tx['type'], ['withdrawal', 'transfer_out']) ? '-' : '+'; ?>
                            ₹<?php echo number_format($tx['amount'], 2); ?>
                        </td>
                        <td class="amount">₹<?php echo number_format($tx['balance_after'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (isset($transactions[count($transactions)-1]['balance_after'])): ?>
                    <tr class="total-row">
                        <td colspan="5" style="text-align: right;">Closing Balance:</td>
                        <td class="amount">₹<?php echo number_format($transactions[count($transactions)-1]['balance_after'], 2); ?></td>
                    </tr>
                <?php endif; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p>This is a computer generated statement and does not require a signature.</p>
        <p>If you have any questions about this statement, please contact our customer service.</p>
        <p>Generated on: <?php echo date('d M Y, h:i A'); ?></p>
    </div>
</body>
</html>
<?php
    exit();
} catch (Exception $e) {
    error_log('Statement generation error: ' . $e->getMessage());
    http_response_code(500);
    exit('Error generating statement');
}