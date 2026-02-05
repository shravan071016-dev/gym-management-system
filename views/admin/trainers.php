<?php
require_once __DIR__ . '/../../php/controllers/admin/trainer_controller.php';

$controller = new TrainerController();
$trainers = $controller->getAllTrainers();

$pageTitle = "Trainer Management";
ob_start();
?>

<div class="container-fluid">
    <!-- Trainers List -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="card-title mb-0">Trainers</h5>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTrainerModal">
                        <i class="bx bx-plus"></i> Add Trainer
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($trainers as $trainer): ?>
                <div class="col-md-4 col-xl-3">
                    <div class="card">
                        <div class="card-body">
                            <div class="text-center">
                                <img src="<?php echo $trainer['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                                     class="rounded-circle avatar-xl mb-3" alt="Profile">
                                <h5 class="mb-1">
                                    <?php echo htmlspecialchars($trainer['first_name'] . ' ' . $trainer['last_name']); ?>
                                </h5>
                                <p class="text-muted mb-3">
                                    <?php echo htmlspecialchars($trainer['email']); ?>
                                </p>
                                <div class="mb-3">
                                    <span class="badge bg-<?php echo $trainer['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($trainer['status']); ?>
                                    </span>
                                </div>
                                <div class="d-flex justify-content-center gap-2">
                                    <h6 class="mb-0"><?php echo $trainer['active_members']; ?></h6>
                                    <p class="text-muted mb-0">Active Members</p>
                                </div>
                            </div>
                            <div class="d-grid mt-3">
                                <a href="trainer_details.php?id=<?php echo $trainer['user_id']; ?>" 
                                   class="btn btn-primary">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Trainer Modal -->
<div class="modal fade" id="addTrainerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Trainer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addTrainerForm" class="needs-validation" novalidate>
                    <input type="hidden" name="role" value="trainer">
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
                        <div class="col-12">
                            <label class="form-label">Specializations</label>
                            <select class="form-select" name="specializations[]" multiple required>
                                <option value="weight_training">Weight Training</option>
                                <option value="cardio">Cardio</option>
                                <option value="yoga">Yoga</option>
                                <option value="pilates">Pilates</option>
                                <option value="crossfit">CrossFit</option>
                                <option value="martial_arts">Martial Arts</option>
                                <option value="nutrition">Nutrition</option>
                            </select>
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
                <button type="submit" form="addTrainerForm" class="btn btn-primary">Add Trainer</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addTrainerForm = document.getElementById('addTrainerForm');
    
    addTrainerForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            formData.append('action', 'add_trainer');
            
            fetch('/gym/php/controllers/admin/user_controller.php', {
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
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
