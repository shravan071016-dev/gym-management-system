<?php
require_once __DIR__ . '/../../php/controllers/admin/payment_controller.php';

$paymentId = $_GET['id'] ?? 0;
$controller = new PaymentController();
$payment = $controller->getPaymentDetails($paymentId);

if (!$payment) {
    header('Location: members.php');
    exit();
}

// Format payment date
$paymentDate = new DateTime($payment['payment_date']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt #<?php echo $payment['receipt_number']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .receipt {
                padding: 0 !important;
                box-shadow: none !important;
            }
            body {
                padding: 0 !important;
                margin: 0 !important;
            }
        }
        body {
            background-color: #f8f9fa;
            padding: 2rem;
        }
        .receipt {
            background-color: white;
            padding: 2rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            max-width: 800px;
            margin: 0 auto;
        }
        .receipt-header {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
        }
        .gym-logo {
            max-width: 150px;
            height: auto;
        }
        .receipt-footer {
            border-top: 1px solid #dee2e6;
            margin-top: 2rem;
            padding-top: 1rem;
            font-size: 0.875rem;
        }
        .payment-info {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 0.5rem;
            margin: 1rem 0;
        }
        .status-badge {
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
        }
    </style>
</head>
<body>
    <div class="receipt">
        <!-- Receipt Header -->
        <div class="receipt-header">
            <div class="row align-items-center">
                <div class="col-6">
                    <img src="/gym/assets/images/logo.png" alt="Gym Logo" class="gym-logo">
                    <h4 class="mt-2">FitLife Gym</h4>
                    <p class="mb-0">123 Fitness Street</p>
                    <p class="mb-0">Mumbai, Maharashtra 400001</p>
                    <p class="mb-0">Phone: +91 98765 43210</p>
                    <p class="mb-0">Email: info@fitlifegym.com</p>
                </div>
                <div class="col-6 text-end">
                    <h2 class="mb-4">RECEIPT</h2>
                    <p class="mb-1"><strong>Receipt #:</strong> <?php echo $payment['receipt_number']; ?></p>
                    <p class="mb-1"><strong>Date:</strong> <?php echo $paymentDate->format('d M Y'); ?></p>
                    <p class="mb-0"><strong>Time:</strong> <?php echo $paymentDate->format('h:i A'); ?></p>
                </div>
            </div>
        </div>

        <!-- Member Information -->
        <div class="row mb-4">
            <div class="col-6">
                <h5>Bill To:</h5>
                <p class="mb-1"><strong><?php echo $payment['first_name'] . ' ' . $payment['last_name']; ?></strong></p>
                <p class="mb-1"><?php echo $payment['email']; ?></p>
                <p class="mb-0"><?php echo $payment['phone']; ?></p>
            </div>
            <div class="col-6 text-end">
                <span class="status-badge bg-<?php echo $payment['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                    <?php echo ucfirst($payment['payment_status']); ?>
                </span>
            </div>
        </div>

        <!-- Payment Details -->
        <div class="payment-info">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Package:</strong> <?php echo $payment['package_name']; ?></p>
                    <p class="mb-1"><strong>Validity:</strong> <?php echo date('d M Y', strtotime($payment['start_date'])); ?> to <?php echo date('d M Y', strtotime($payment['end_date'])); ?></p>
                    <p class="mb-0"><strong>Payment Method:</strong> <?php echo ucfirst($payment['payment_method']); ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-1"><strong>Package Price:</strong> ₹<?php echo number_format($payment['package_price'], 2); ?></p>
                    <p class="mb-1"><strong>Amount Paid:</strong> ₹<?php echo number_format($payment['amount'], 2); ?></p>
                    <p class="mb-0"><strong>Balance:</strong> ₹<?php echo number_format($payment['balance'], 2); ?></p>
                </div>
            </div>
        </div>

        <?php if (!empty($payment['notes'])): ?>
        <div class="mt-4">
            <h6>Notes:</h6>
            <p class="mb-0"><?php echo nl2br(htmlspecialchars($payment['notes'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Receipt Footer -->
        <div class="receipt-footer text-center">
            <p class="mb-0">Thank you for choosing FitLife Gym!</p>
            <p class="mb-0">This is a computer-generated receipt and does not require a signature.</p>
        </div>

        <!-- Print Button -->
        <div class="text-center mt-4 no-print">
            <button class="btn btn-primary" onclick="window.print()">
                <i class="bx bx-printer"></i> Print Receipt
            </button>
            <button class="btn btn-secondary" onclick="window.close()">
                <i class="bx bx-x"></i> Close
            </button>
        </div>
    </div>
</body>
</html>
