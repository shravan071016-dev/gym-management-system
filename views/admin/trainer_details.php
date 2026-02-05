<?php
require_once __DIR__ . '/../../php/controllers/admin/trainer_controller.php';

$trainerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$controller = new TrainerController();
$trainer = $controller->getTrainerDetails($trainerId);
$assignments = $controller->getTrainerAssignments($trainerId);
$availableMembers = $controller->getAvailableMembers();

if (!$trainer) {
    header('Location: trainers.php');
    exit();
}

$pageTitle = "Trainer Details";
ob_start();
?>

<div class="container-fluid">
    <!-- Trainer Profile -->
    <div class="row">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="text-center">
                        <img src="<?php echo $trainer['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                             class="rounded-circle avatar-xl mb-3" alt="Profile">
                        <h4 class="mb-1">
                            <?php echo htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']); ?>
                        </h4>
                        <p class="text-muted mb-3">
                            <?php echo htmlspecialchars($trainer['email']); ?>
                        </p>
                        <div class="mb-3">
                            <span class="badge bg-<?php echo $trainer['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($trainer['status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="mb-4">
                        <h5 class="card-title">Contact Information</h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tr>
                                    <th>Phone:</th>
                                    <td><?php echo htmlspecialchars($trainer['phone']); ?></td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><?php echo htmlspecialchars($trainer['email']); ?></td>
                                </tr>
                                <tr>
                                    <th>Joined:</th>
                                    <td><?php echo date('d M Y', strtotime($trainer['created_at'])); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="card-title">Specializations</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($trainer['specializations'] as $specialization): ?>
                            <span class="badge bg-info">
                                <?php echo ucwords(str_replace('_', ' ', $specialization)); ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h5 class="card-title">Quick Stats</h5>
                        <div class="row text-center">
                            <div class="col-6">
                                <h4 class="mb-1"><?php echo $trainer['active_members']; ?></h4>
                                <p class="text-muted mb-0">Active Members</p>
                            </div>
                            <div class="col-6">
                                <h4 class="mb-1"><?php echo $trainer['total_sessions']; ?></h4>
                                <p class="text-muted mb-0">Total Sessions</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-8">
            <!-- Current Assignments -->
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h5 class="card-title mb-0">Current Assignments</h5>
                        </div>
                        <div class="col-auto">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" 
                                    data-bs-target="#assignMemberModal">
                                <i class="bx bx-plus"></i> Assign Member
                            </button>
                        </div>
                    </div>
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
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignments as $assignment): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($assignment['member_name']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($assignment['package_name']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($assignment['start_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($assignment['end_date'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $assignment['status'] === 'active' ? 'success' : 'danger'; ?>">
                                            <?php echo ucfirst($assignment['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="endAssignment(<?php echo $assignment['assignment_id']; ?>)">
                                            End Assignment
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

<!-- Assign Member Modal -->
<div class="modal fade" id="assignMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="assignMemberForm" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="assign_member">
                    <input type="hidden" name="trainer_id" value="<?php echo $trainerId; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Select Member</label>
                        <select class="form-select" name="member_id" required>
                            <option value="">Choose...</option>
                            <?php foreach ($availableMembers as $member): ?>
                            <option value="<?php echo $member['user_id']; ?>">
                                <?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?>
                                (<?php echo htmlspecialchars($member['package_name']); ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" class="form-control" name="start_date" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">End Date</label>
                        <input type="date" class="form-control" name="end_date" 
                               value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="assignMemberForm" class="btn btn-primary">Assign</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const assignMemberForm = document.getElementById('assignMemberForm');
    
    assignMemberForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            
            fetch('/gym/php/controllers/admin/trainer_controller.php', {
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
        this.classList.add('was-validated');
    });
});

function endAssignment(assignmentId) {
    if (confirm('Are you sure you want to end this assignment?')) {
        const formData = new FormData();
        formData.append('action', 'end_assignment');
        formData.append('assignment_id', assignmentId);
        
        fetch('/gym/php/controllers/admin/trainer_controller.php', {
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
}
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
