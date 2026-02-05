<?php
require_once __DIR__ . '/../../php/controllers/admin/alert_controller.php';

$controller = new AlertController();
$stats = $controller->getExpiryStats();
$expiringMemberships = $controller->getExpiringMemberships();
$expiredMemberships = $controller->getExpiredMemberships();

$pageTitle = "Membership Alerts";
ob_start();
?>

<div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h5 class="mb-1"><?php echo $stats['expiring_7_days']; ?></h5>
                            <p class="text-muted mb-0">Expiring in 7 Days</p>
                        </div>
                        <div class="avatar avatar-sm bg-danger-subtle rounded">
                            <i class="bx bx-time-five"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h5 class="mb-1"><?php echo $stats['expiring_30_days']; ?></h5>
                            <p class="text-muted mb-0">Expiring in 30 Days</p>
                        </div>
                        <div class="avatar avatar-sm bg-warning-subtle rounded">
                            <i class="bx bx-calendar-exclamation"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h5 class="mb-1"><?php echo $stats['expired']; ?></h5>
                            <p class="text-muted mb-0">Expired Memberships</p>
                        </div>
                        <div class="avatar avatar-sm bg-danger-subtle rounded">
                            <i class="bx bx-x-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h5 class="mb-1"><?php echo $stats['renewal_rate']; ?>%</h5>
                            <p class="text-muted mb-0">30-Day Renewal Rate</p>
                        </div>
                        <div class="avatar avatar-sm bg-success-subtle rounded">
                            <i class="bx bx-refresh"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Expiring Memberships -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Expiring Memberships</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Package</th>
                            <th>Expiry Date</th>
                            <th>Days Remaining</th>
                            <th>Last Payment</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expiringMemberships as $membership): ?>
                        <tr class="<?php echo $membership['days_remaining'] <= 7 ? 'table-danger' : 
                                       ($membership['days_remaining'] <= 15 ? 'table-warning' : ''); ?>">
                            <td>
                                <?php echo htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($membership['package_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($membership['end_date'])); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $membership['days_remaining'] <= 7 ? 'danger' : 
                                    ($membership['days_remaining'] <= 15 ? 'warning' : 'info'); ?>">
                                    <?php echo $membership['days_remaining']; ?> days
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($membership['last_payment_date'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="mailto:<?php echo $membership['email']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-envelope"></i>
                                    </a>
                                    <a href="tel:<?php echo $membership['phone']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-phone"></i>
                                    </a>
                                </div>
                            </td>
                            <td>
                                <a href="process_payment.php?membership_id=<?php echo $membership['membership_id']; ?>" 
                                   class="btn btn-sm btn-primary">
                                    Process Renewal
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Expired Memberships -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="card-title mb-0">Expired Memberships</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Package</th>
                            <th>Expiry Date</th>
                            <th>Days Expired</th>
                            <th>Last Payment</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expiredMemberships as $membership): ?>
                        <tr class="table-danger">
                            <td>
                                <?php echo htmlspecialchars($membership['first_name'] . ' ' . $membership['last_name']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($membership['package_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($membership['end_date'])); ?></td>
                            <td>
                                <span class="badge bg-danger">
                                    <?php echo $membership['days_expired']; ?> days ago
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($membership['last_payment_date'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <a href="mailto:<?php echo $membership['email']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-envelope"></i>
                                    </a>
                                    <a href="tel:<?php echo $membership['phone']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-phone"></i>
                                    </a>
                                </div>
                            </td>
                            <td>
                                <a href="process_payment.php?membership_id=<?php echo $membership['membership_id']; ?>" 
                                   class="btn btn-sm btn-primary">
                                    Process Renewal
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
