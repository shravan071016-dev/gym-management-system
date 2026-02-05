<?php
require_once __DIR__ . '/../../php/controllers/admin/payment_controller.php';

$membershipId = $_GET['membership_id'] ?? 0;
$controller = new PaymentController();
$pendingPayments = $controller->getPendingPayments();

// Find the current membership in pending payments
$currentMembership = null;
foreach ($pendingPayments as $payment) {
    if ($payment['membership_id'] == $membershipId) {
        $currentMembership = $payment;
        break;
    }
}

if (!$currentMembership && $membershipId !== 0) {
    header('Location: members.php');
    exit();
}

$pageTitle = "Process Payment";
ob_start();
?>

<div class="container-fluid">
    <?php if ($membershipId === 0): ?>
    <!-- Pending Payments List -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Pending Payments</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Package</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Package Price</th>
                            <th>Paid Amount</th>
                            <th>Balance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingPayments as $payment): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($payment['package_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($payment['start_date'])); ?></td>
                            <td><?php echo date('d M Y', strtotime($payment['end_date'])); ?></td>
                            <td>₹<?php echo number_format($payment['package_price'], 2); ?></td>
                            <td>₹<?php echo number_format($payment['total_paid'] ?? 0, 2); ?></td>
                            <td>₹<?php echo number_format($payment['balance'], 2); ?></td>
                            <td>
                                <a href="?membership_id=<?php echo $payment['membership_id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    Process Payment
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Payment Processing Form -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Process Payment</h5>
                    <a href="process_payment.php" class="btn btn-outline-primary btn-sm">
                        <i class="bx bx-arrow-back"></i> Back to List
                    </a>
                </div>
                <div class="card-body">
                    <form id="paymentForm" class="needs-validation" novalidate>
                        <input type="hidden" name="membership_id" value="<?php echo $currentMembership['membership_id']; ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Member Name</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentMembership['first_name'] . ' ' . $currentMembership['last_name']); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Package</label>
                                <input type="text" class="form-control" 
                                       value="<?php echo htmlspecialchars($currentMembership['package_name']); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Package Price</label>
                                <input type="text" class="form-control" 
                                       value="₹<?php echo number_format($currentMembership['package_price'], 2); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Paid Amount</label>
                                <input type="text" class="form-control" 
                                       value="₹<?php echo number_format($currentMembership['total_paid'] ?? 0, 2); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Balance</label>
                                <input type="text" class="form-control" 
                                       value="₹<?php echo number_format($currentMembership['balance'], 2); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Type</label>
                                <select class="form-select" name="payment_type" required>
                                    <option value="">Select Payment Type</option>
                                    <option value="full">Full Payment</option>
                                    <option value="partial">Partial Payment</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Method</label>
                                <select class="form-select" name="payment_method" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="upi">UPI</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Amount</label>
                                <input type="number" class="form-control" name="amount" 
                                       max="<?php echo $currentMembership['balance']; ?>" 
                                       step="0.01" required>
                                <div class="form-text">Maximum amount: ₹<?php echo number_format($currentMembership['balance'], 2); ?></div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                Process Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Payment History -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment History</h5>
                </div>
                <div class="card-body">
                    <?php 
                    $payments = $controller->getMembershipPayments($currentMembership['membership_id']);
                    foreach ($payments as $payment):
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="mb-1">₹<?php echo number_format($payment['amount'], 2); ?></h6>
                            <small class="text-muted">
                                <?php echo date('d M Y h:i A', strtotime($payment['payment_date'])); ?>
                            </small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-<?php echo $payment['payment_status'] === 'completed' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($payment['payment_status']); ?>
                            </span>
                            <br>
                            <a href="receipt.php?id=<?php echo $payment['payment_id']; ?>" 
                               target="_blank" class="text-decoration-none">
                                View Receipt
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentForm = document.getElementById('paymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (this.checkValidity()) {
                const formData = new FormData(this);
                
                fetch('/gym/php/controllers/admin/payment_controller.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Open receipt in new window
                        window.open(`receipt.php?id=${data.payment_id}`, '_blank');
                        // Redirect to pending payments list
                        window.location.href = 'process_payment.php';
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
            this.classList.add('was-validated');
        });
    }
});
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
