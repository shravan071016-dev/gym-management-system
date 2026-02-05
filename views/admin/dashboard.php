<?php
require_once __DIR__ . '/../../php/controllers/admin/dashboard_controller.php';

$dashboard = new DashboardController();
$stats = $dashboard->getDashboardStats();

$pageTitle = "Admin Dashboard";
ob_start();
?>

<div class="container-fluid">
    <!-- Statistics Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-0">Total Members</h6>
                            <h2 class="mb-0"><?php echo $stats['total_members']; ?></h2>
                        </div>
                        <div class="ms-3">
                            <i class="bx bxs-user-detail display-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card h-100" style="background: linear-gradient(45deg, #28a745, #20c997);">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-0">Active Memberships</h6>
                            <h2 class="mb-0"><?php echo $stats['active_members']; ?></h2>
                        </div>
                        <div class="ms-3">
                            <i class="bx bxs-id-card display-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card h-100" style="background: linear-gradient(45deg, #17a2b8, #0dcaf0);">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-0">Total Trainers</h6>
                            <h2 class="mb-0"><?php echo $stats['total_trainers']; ?></h2>
                        </div>
                        <div class="ms-3">
                            <i class="bx bxs-user-voice display-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card h-100" style="background: linear-gradient(45deg, #dc3545, #fd7e14);">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-0">Monthly Revenue</h6>
                            <h2 class="mb-0">₹<?php echo number_format($stats['monthly_revenue'], 2); ?></h2>
                        </div>
                        <div class="ms-3">
                            <i class="bx bxs-wallet display-6"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Pending Approvals -->
        <?php if ($stats['pending_approvals'] > 0): ?>
        <div class="col-12 mb-4">
            <div class="alert alert-warning d-flex align-items-center" role="alert">
                <i class="bx bxs-bell me-2"></i>
                <div>
                    You have <?php echo $stats['pending_approvals']; ?> pending member approval(s).
                    <a href="members.php?filter=pending" class="alert-link ms-2">Review now</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Attendance Chart -->
        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Weekly Attendance</h5>
                </div>
                <div class="card-body">
                    <canvas id="attendanceChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Expiring Memberships -->
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="card-title mb-0">Expiring Memberships</h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <?php foreach ($stats['expiring_memberships'] as $membership): ?>
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($membership['package_name']); ?></small>
                                </div>
                                <span class="badge bg-warning">
                                    Expires <?php echo date('d M', strtotime($membership['end_date'])); ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Payments</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Member</th>
                                    <th>Package</th>
                                    <th>Amount</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_payments'] as $payment): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($payment['package_name']); ?></td>
                                    <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td><?php echo date('d M Y, h:i A', strtotime($payment['payment_date'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary btn-print" data-payment-id="<?php echo $payment['payment_id']; ?>">
                                            <i class="bx bxs-printer"></i> Receipt
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Prepare attendance data for the chart
    const attendanceData = <?php echo json_encode($stats['attendance_stats']); ?>;
    const dates = attendanceData.map(item => item.date);
    const counts = attendanceData.map(item => item.count);

    // Create attendance chart
    const ctx = document.getElementById('attendanceChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates,
            datasets: [{
                label: 'Daily Attendance',
                data: counts,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
});
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
