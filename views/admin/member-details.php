<?php
require_once __DIR__ . '/../../php/controllers/admin/member_details_controller.php';

$memberId = $_GET['id'] ?? 0;
$controller = new MemberDetailsController();
$member = $controller->getMemberDetails($memberId);

if (!$member) {
    header('Location: members.php');
    exit();
}

$pageTitle = "Member Details";
ob_start();
?>

<div class="container-fluid">
    <!-- Back Button and Actions -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="members.php" class="btn btn-outline-primary">
            <i class="bx bx-arrow-back"></i> Back to Members
        </a>
        <div class="btn-group">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editMemberModal">
                <i class="bx bx-edit"></i> Edit Member
            </button>
            <?php if ($member['status'] === 'active'): ?>
            <button type="button" class="btn btn-danger" onclick="deactivateMember(<?php echo $member['user_id']; ?>)">
                <i class="bx bx-user-x"></i> Deactivate
            </button>
            <?php else: ?>
            <button type="button" class="btn btn-success" onclick="activateMember(<?php echo $member['user_id']; ?>)">
                <i class="bx bx-user-check"></i> Activate
            </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Member Profile -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?php echo $member['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                         class="rounded-circle img-thumbnail mb-3" style="width: 150px; height: 150px;" alt="Profile">
                    <h4><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></h4>
                    <p class="text-muted mb-1"><?php echo htmlspecialchars($member['email']); ?></p>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($member['phone']); ?></p>
                    
                    <div class="d-flex justify-content-center mb-3">
                        <span class="badge bg-<?php echo $member['status'] === 'active' ? 'success' : 'danger'; ?> px-3 py-2">
                            <?php echo ucfirst($member['status']); ?>
                        </span>
                    </div>
                    
                    <div class="border-top pt-3">
                        <div class="row">
                            <div class="col">
                                <p class="text-muted mb-0">Member Since</p>
                                <h6><?php echo date('d M Y', strtotime($member['created_at'])); ?></h6>
                            </div>
                            <div class="col">
                                <p class="text-muted mb-0">Last Login</p>
                                <h6><?php echo $member['last_login'] ? date('d M Y', strtotime($member['last_login'])) : 'Never'; ?></h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Member Details -->
        <div class="col-md-8">
            <!-- Current Membership -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Current Membership</h5>
                    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newMembershipModal">
                        <i class="bx bx-plus"></i> New Membership
                    </button>
                </div>
                <div class="card-body">
                    <?php if (isset($member['membership'])): ?>
                    <div class="membership-card">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="text-white"><?php echo htmlspecialchars($member['membership']['package_name']); ?></h5>
                                <p class="mb-0 text-white-50">
                                    Valid until: <?php echo date('d M Y', strtotime($member['membership']['end_date'])); ?>
                                </p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <h6 class="text-white">Status: <?php echo ucfirst($member['membership']['status']); ?></h6>
                                <?php if ($member['membership']['trainer']): ?>
                                <p class="mb-0 text-white-50">
                                    Trainer: <?php echo htmlspecialchars($member['membership']['trainer']['name']); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-3">
                        <i class="bx bx-package display-4 text-muted"></i>
                        <p class="mb-0">No active membership</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attendance History -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Attendance History</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($member['attendance'] as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['check_in'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($record['check_in'])); ?></td>
                                    <td>
                                        <?php echo $record['check_out'] ? date('h:i A', strtotime($record['check_out'])) : '-'; ?>
                                    </td>
                                    <td>
                                        <?php
                                        if ($record['check_out']) {
                                            $duration = strtotime($record['check_out']) - strtotime($record['check_in']);
                                            echo floor($duration / 3600) . 'h ' . floor(($duration % 3600) / 60) . 'm';
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Payment History -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Payment History</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Package</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($member['payments'] as $payment): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($payment['package_name']); ?></td>
                                    <td>₹<?php echo number_format($payment['amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $payment['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                            <?php echo ucfirst($payment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="viewReceipt(<?php echo $payment['payment_id']; ?>)">
                                            <i class="bx bx-receipt"></i> Receipt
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

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editMemberForm" class="needs-validation" novalidate>
                    <input type="hidden" name="user_id" value="<?php echo $member['user_id']; ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" 
                                   value="<?php echo htmlspecialchars($member['first_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" 
                                   value="<?php echo htmlspecialchars($member['last_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" 
                                   value="<?php echo htmlspecialchars($member['email']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" 
                                   value="<?php echo htmlspecialchars($member['phone']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Profile Image</label>
                            <input type="file" class="form-control" name="profile_image" accept="image/*">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="editMemberForm" class="btn btn-primary">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<!-- New Membership Modal -->
<div class="modal fade" id="newMembershipModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Membership</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="newMembershipForm" class="needs-validation" novalidate>
                    <input type="hidden" name="user_id" value="<?php echo $member['user_id']; ?>">
                    <div class="mb-3">
                        <label class="form-label">Membership Package</label>
                        <select class="form-select" name="package_id" required>
                            <option value="">Select Package</option>
                            <?php foreach ($controller->getMembershipPackages() as $package): ?>
                            <option value="<?php echo $package['package_id']; ?>">
                                <?php echo htmlspecialchars($package['name']); ?> - 
                                ₹<?php echo number_format($package['price'], 2); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" name="start_date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trainer (Optional)</label>
                        <select class="form-select" name="trainer_id">
                            <option value="">No Trainer</option>
                            <?php foreach ($controller->getTrainers() as $trainer): ?>
                            <option value="<?php echo $trainer['user_id']; ?>">
                                <?php echo htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="newMembershipForm" class="btn btn-primary">Create Membership</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Edit Member Form Submission
    const editMemberForm = document.getElementById('editMemberForm');
    editMemberForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            formData.append('action', 'edit');
            
            fetch('/gym/php/controllers/admin/member_details_controller.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }
    });

    // New Membership Form Submission
    const newMembershipForm = document.getElementById('newMembershipForm');
    newMembershipForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            formData.append('action', 'new_membership');
            
            fetch('/gym/php/controllers/admin/member_details_controller.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }
    });
});

function activateMember(userId) {
    if (confirm('Are you sure you want to activate this member?')) {
        updateMemberStatus(userId, 'activate');
    }
}

function deactivateMember(userId) {
    if (confirm('Are you sure you want to deactivate this member?')) {
        updateMemberStatus(userId, 'deactivate');
    }
}

function updateMemberStatus(userId, action) {
    fetch('/gym/php/controllers/admin/member_details_controller.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=${action}&user_id=${userId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function viewReceipt(paymentId) {
    window.open(`/gym/views/admin/receipt.php?id=${paymentId}`, '_blank');
}
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
