<?php
require_once __DIR__ . '/../../php/controllers/admin/announcement_controller.php';

$controller = new AnnouncementController();
$stats = $controller->getAnnouncementStats();

// Get filters from query parameters
$filters = [
    'status' => $_GET['status'] ?? '',
    'target_role' => $_GET['target_role'] ?? '',
    'priority' => $_GET['priority'] ?? ''
];

$announcements = $controller->getAnnouncements($filters);

$pageTitle = "Announcement Management";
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
                            <h5 class="mb-1"><?php echo $stats['total_announcements']; ?></h5>
                            <p class="text-muted mb-0">Total Announcements</p>
                        </div>
                        <div class="avatar avatar-sm bg-primary-subtle rounded">
                            <i class="bx bx-megaphone"></i>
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
                            <h5 class="mb-1"><?php echo $stats['active_announcements']; ?></h5>
                            <p class="text-muted mb-0">Active Announcements</p>
                        </div>
                        <div class="avatar avatar-sm bg-success-subtle rounded">
                            <i class="bx bx-broadcast"></i>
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
                            <h5 class="mb-1"><?php echo $stats['high_priority']; ?></h5>
                            <p class="text-muted mb-0">High Priority</p>
                        </div>
                        <div class="avatar avatar-sm bg-warning-subtle rounded">
                            <i class="bx bx-error-circle"></i>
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
                            <h5 class="mb-1"><?php echo $stats['recent_announcements']; ?></h5>
                            <p class="text-muted mb-0">Recent (7 Days)</p>
                        </div>
                        <div class="avatar avatar-sm bg-info-subtle rounded">
                            <i class="bx bx-time"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcements List -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="card-title mb-0">Announcements</h5>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAnnouncementModal">
                        <i class="bx bx-plus"></i> Create Announcement
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Filters -->
            <form id="filterForm" class="row g-3 mb-4">
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filters['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="target_role">
                        <option value="">All Roles</option>
                        <option value="all" <?php echo $filters['target_role'] === 'all' ? 'selected' : ''; ?>>Everyone</option>
                        <option value="member" <?php echo $filters['target_role'] === 'member' ? 'selected' : ''; ?>>Members</option>
                        <option value="trainer" <?php echo $filters['target_role'] === 'trainer' ? 'selected' : ''; ?>>Trainers</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="priority">
                        <option value="">All Priority</option>
                        <option value="high" <?php echo $filters['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $filters['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $filters['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        Apply Filters
                    </button>
                </div>
            </form>

            <!-- Announcements -->
            <div class="announcement-list">
                <?php foreach ($announcements as $announcement): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-3">
                            <h5 class="card-title mb-0 flex-grow-1">
                                <?php echo htmlspecialchars($announcement['title']); ?>
                            </h5>
                            <div class="flex-shrink-0">
                                <span class="badge bg-<?php 
                                    echo $announcement['priority'] === 'high' ? 'danger' : 
                                         ($announcement['priority'] === 'medium' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($announcement['priority']); ?> Priority
                                </span>
                                <span class="badge bg-<?php echo $announcement['status'] === 'active' ? 'success' : 'secondary'; ?> ms-1">
                                    <?php echo ucfirst($announcement['status']); ?>
                                </span>
                            </div>
                        </div>
                        <p class="card-text">
                            <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
                        </p>
                        <div class="d-flex align-items-center mt-3">
                            <div class="flex-grow-1">
                                <small class="text-muted">
                                    Created by <?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?>
                                    on <?php echo date('d M Y h:i A', strtotime($announcement['created_at'])); ?>
                                </small>
                                <br>
                                <small class="text-muted">
                                    Valid until: <?php echo date('d M Y', strtotime($announcement['valid_until'])); ?>
                                </small>
                            </div>
                            <div class="flex-shrink-0">
                                <button type="button" class="btn btn-sm btn-primary me-1" 
                                        onclick="editAnnouncement(<?php echo $announcement['announcement_id']; ?>)">
                                    <i class="bx bx-edit"></i> Edit
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" 
                                        onclick="deleteAnnouncement(<?php echo $announcement['announcement_id']; ?>)">
                                    <i class="bx bx-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                        <?php if ($announcement['unread_count'] > 0): ?>
                        <div class="mt-2">
                            <span class="badge bg-info">
                                <?php echo $announcement['unread_count']; ?> unread notifications
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Create Announcement Modal -->
<div class="modal fade" id="createAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="createAnnouncementForm" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Content</label>
                            <textarea class="form-control" name="content" rows="5" required></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Target Role</label>
                            <select class="form-select" name="target_role" required>
                                <option value="all">Everyone</option>
                                <option value="member">Members Only</option>
                                <option value="trainer">Trainers Only</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Priority</label>
                            <select class="form-select" name="priority" required>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Valid Until</label>
                            <input type="date" class="form-control" name="valid_until" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="createAnnouncementForm" class="btn btn-primary">Create</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Announcement Modal -->
<div class="modal fade" id="editAnnouncementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Announcement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editAnnouncementForm" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="announcement_id" id="editAnnouncementId">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Content</label>
                            <textarea class="form-control" name="content" rows="5" required></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Priority</label>
                            <select class="form-select" name="priority" required>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Valid Until</label>
                            <input type="date" class="form-control" name="valid_until" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="editAnnouncementForm" class="btn btn-primary">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Create Announcement Form
    const createAnnouncementForm = document.getElementById('createAnnouncementForm');
    createAnnouncementForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            
            fetch('/gym/php/controllers/admin/announcement_controller.php', {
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

    // Edit Announcement Form
    const editAnnouncementForm = document.getElementById('editAnnouncementForm');
    editAnnouncementForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            
            fetch('/gym/php/controllers/admin/announcement_controller.php', {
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

    // Filter Form
    const filterForm = document.getElementById('filterForm');
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams(formData);
        window.location.href = '?' + params.toString();
    });
});

function editAnnouncement(id) {
    fetch(`/gym/php/controllers/admin/announcement_controller.php?action=get&id=${id}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const form = document.getElementById('editAnnouncementForm');
            form.querySelector('[name="announcement_id"]').value = data.announcement.announcement_id;
            form.querySelector('[name="title"]').value = data.announcement.title;
            form.querySelector('[name="content"]').value = data.announcement.content;
            form.querySelector('[name="priority"]').value = data.announcement.priority;
            form.querySelector('[name="valid_until"]').value = data.announcement.valid_until;
            form.querySelector('[name="status"]').value = data.announcement.status;
            
            new bootstrap.Modal(document.getElementById('editAnnouncementModal')).show();
        } else {
            alert(data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function deleteAnnouncement(id) {
    if (confirm('Are you sure you want to delete this announcement?')) {
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('announcement_id', id);
        
        fetch('/gym/php/controllers/admin/announcement_controller.php', {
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
