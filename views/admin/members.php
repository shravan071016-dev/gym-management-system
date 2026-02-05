<?php
require_once __DIR__ . '/../../php/controllers/admin/members_controller.php';

$membersController = new MembersController();
$filter = $_GET['filter'] ?? 'all';
$members = $membersController->getMembers($filter);

$pageTitle = "Member Management";
ob_start();
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Member Management</h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
            <i class="bx bx-plus"></i> Add New Member
        </button>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <select class="form-select" id="statusFilter">
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Members</option>
                        <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active Members</option>
                        <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending Approval</option>
                        <option value="inactive" <?php echo $filter === 'inactive' ? 'selected' : ''; ?>>Inactive Members</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" id="trainerFilter">
                        <option value="">All Trainers</option>
                        <?php foreach ($membersController->getTrainers() as $trainer): ?>
                        <option value="<?php echo $trainer['user_id']; ?>">
                            <?php echo htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="input-group">
                        <input type="text" class="form-control" id="searchInput" placeholder="Search members...">
                        <button class="btn btn-outline-secondary" type="button">
                            <i class="bx bx-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Members Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Contact</th>
                            <th>Membership</th>
                            <th>Trainer</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $member['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                                         class="rounded-circle me-2" width="40" height="40" alt="Profile">
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?></h6>
                                        <small class="text-muted">Joined: <?php echo date('d M Y', strtotime($member['created_at'])); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div><?php echo htmlspecialchars($member['email']); ?></div>
                                    <small class="text-muted"><?php echo htmlspecialchars($member['phone']); ?></small>
                                </div>
                            </td>
                            <td>
                                <?php if (isset($member['membership'])): ?>
                                <div>
                                    <div><?php echo htmlspecialchars($member['membership']['package_name']); ?></div>
                                    <small class="text-muted">
                                        Expires: <?php echo date('d M Y', strtotime($member['membership']['end_date'])); ?>
                                    </small>
                                </div>
                                <?php else: ?>
                                <span class="badge bg-warning">No Active Membership</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (isset($member['trainer'])): ?>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $member['trainer']['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                                         class="rounded-circle me-2" width="30" height="30" alt="Trainer">
                                    <div><?php echo htmlspecialchars($member['trainer']['first_name'] . ' ' . $member['trainer']['last_name']); ?></div>
                                </div>
                                <?php else: ?>
                                <span class="badge bg-secondary">No Trainer Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $statusClass = [
                                    'active' => 'success',
                                    'pending' => 'warning',
                                    'inactive' => 'danger'
                                ][$member['status']];
                                ?>
                                <span class="badge bg-<?php echo $statusClass; ?>">
                                    <?php echo ucfirst($member['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-sm btn-primary" 
                                            onclick="viewMember(<?php echo $member['user_id']; ?>)">
                                        <i class="bx bx-show"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-info" 
                                            onclick="editMember(<?php echo $member['user_id']; ?>)">
                                        <i class="bx bx-edit"></i>
                                    </button>
                                    <?php if ($member['status'] === 'pending'): ?>
                                    <button type="button" class="btn btn-sm btn-success" 
                                            onclick="approveMember(<?php echo $member['user_id']; ?>)">
                                        <i class="bx bx-check"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addMemberForm" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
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
                <button type="submit" form="addMemberForm" class="btn btn-primary">Add Member</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle status filter change
    document.getElementById('statusFilter').addEventListener('change', function() {
        window.location.href = 'members.php?filter=' + this.value;
    });

    // Initialize member form submission
    const addMemberForm = document.getElementById('addMemberForm');
    addMemberForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            fetch('/gym/php/controllers/admin/members_controller.php', {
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

function viewMember(userId) {
    window.location.href = `member-details.php?id=${userId}`;
}

function editMember(userId) {
    window.location.href = `edit-member.php?id=${userId}`;
}

function approveMember(userId) {
    if (confirm('Are you sure you want to approve this member?')) {
        fetch('/gym/php/controllers/admin/members_controller.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=approve&user_id=${userId}`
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
}
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
