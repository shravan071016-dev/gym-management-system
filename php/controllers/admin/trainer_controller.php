<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class TrainerController {
    private $db;
    private $auth;

    public function __construct() {
        $this->db = new Database();
        $this->db->connect();
        $this->auth = new Auth($this->db);
        
        if (!$this->auth->isLoggedIn() || !$this->auth->hasRole('admin')) {
            header('Location: /gym/index.php');
            exit();
        }
    }

    public function getAllTrainers() {
        $query = "SELECT u.*, 
                        (SELECT COUNT(*) FROM trainer_assignments ta 
                         WHERE ta.trainer_id = u.user_id 
                         AND ta.status = 'active') as active_members
                 FROM users u
                 WHERE u.role = 'trainer'
                 ORDER BY u.first_name, u.last_name";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getTrainerDetails($trainerId) {
        $trainerId = (int)$trainerId;

        // Get trainer basic info
        $query = "SELECT u.*, 
                        (SELECT COUNT(*) FROM trainer_assignments ta 
                         WHERE ta.trainer_id = u.user_id 
                         AND ta.status = 'active') as active_members,
                        (SELECT COUNT(*) FROM training_sessions ts 
                         WHERE ts.trainer_id = u.user_id) as total_sessions
                 FROM users u
                 WHERE u.user_id = $trainerId AND u.role = 'trainer'";

        $result = $this->db->query($query);
        if ($result->num_rows === 0) {
            return null;
        }

        $trainer = $result->fetch_assoc();

        // Get trainer specializations
        $query = "SELECT specialization FROM trainer_specializations 
                 WHERE trainer_id = $trainerId";
        $result = $this->db->query($query);
        $trainer['specializations'] = [];
        while ($row = $result->fetch_assoc()) {
            $trainer['specializations'][] = $row['specialization'];
        }

        return $trainer;
    }

    public function getTrainerAssignments($trainerId) {
        $trainerId = (int)$trainerId;

        $query = "SELECT ta.*, 
                        CONCAT(u.first_name, ' ', u.last_name) as member_name,
                        mp.name as package_name
                 FROM trainer_assignments ta
                 JOIN users u ON ta.member_id = u.user_id
                 JOIN memberships m ON ta.membership_id = m.membership_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE ta.trainer_id = $trainerId
                 ORDER BY ta.status DESC, ta.start_date DESC";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getAvailableMembers() {
        $query = "SELECT u.user_id, u.first_name, u.last_name,
                        mp.name as package_name
                 FROM users u
                 JOIN memberships m ON u.user_id = m.user_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE u.role = 'member'
                 AND u.status = 'active'
                 AND m.status = 'active'
                 AND NOT EXISTS (
                     SELECT 1 FROM trainer_assignments ta 
                     WHERE ta.member_id = u.user_id 
                     AND ta.status = 'active'
                 )
                 ORDER BY u.first_name, u.last_name";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function assignMember($data) {
        $trainerId = (int)$data['trainer_id'];
        $memberId = (int)$data['member_id'];
        $startDate = $this->db->escape_string($data['start_date']);
        $endDate = $this->db->escape_string($data['end_date']);

        // Validate dates
        if (strtotime($endDate) <= strtotime($startDate)) {
            return ['success' => false, 'message' => 'End date must be after start date'];
        }

        // Get active membership for member
        $query = "SELECT membership_id FROM memberships 
                 WHERE user_id = $memberId 
                 AND status = 'active'
                 AND end_date >= CURRENT_DATE
                 LIMIT 1";
        $result = $this->db->query($query);
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'No active membership found for this member'];
        }

        $membership = $result->fetch_assoc();
        $membershipId = (int)$membership['membership_id'];

        // Check if member already has an active trainer
        $query = "SELECT 1 FROM trainer_assignments 
                 WHERE member_id = $memberId 
                 AND status = 'active'";
        $result = $this->db->query($query);
        
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Member already has an active trainer'];
        }

        // Create assignment
        $query = "INSERT INTO trainer_assignments 
                 (trainer_id, member_id, membership_id, start_date, end_date, status)
                 VALUES ($trainerId, $memberId, $membershipId, '$startDate', '$endDate', 'active')";

        if ($this->db->query($query)) {
            // Create notification for member
            $query = "INSERT INTO notifications (user_id, title, message, type, reference_id)
                     SELECT $memberId,
                            'Trainer Assigned',
                            CONCAT('You have been assigned to ', first_name, ' ', last_name, 
                                   ' starting from ', '$startDate'),
                            'trainer_assignment',
                            LAST_INSERT_ID()
                     FROM users
                     WHERE user_id = $trainerId";
            $this->db->query($query);

            return ['success' => true, 'message' => 'Member assigned successfully'];
        }

        return ['success' => false, 'message' => 'Failed to assign member'];
    }

    public function endAssignment($assignmentId) {
        $assignmentId = (int)$assignmentId;

        $query = "UPDATE trainer_assignments 
                 SET status = 'inactive', 
                     end_date = CURRENT_DATE
                 WHERE assignment_id = $assignmentId 
                 AND status = 'active'";

        if ($this->db->query($query)) {
            // Get member and trainer details for notification
            $query = "SELECT ta.member_id, ta.trainer_id,
                            CONCAT(u.first_name, ' ', u.last_name) as trainer_name
                     FROM trainer_assignments ta
                     JOIN users u ON ta.trainer_id = u.user_id
                     WHERE ta.assignment_id = $assignmentId";
            $result = $this->db->query($query);
            $assignment = $result->fetch_assoc();

            // Create notification for member
            $query = "INSERT INTO notifications (user_id, title, message, type, reference_id)
                     VALUES ({$assignment['member_id']},
                             'Trainer Assignment Ended',
                             'Your assignment with {$assignment['trainer_name']} has ended',
                             'trainer_assignment',
                             $assignmentId)";
            $this->db->query($query);

            return ['success' => true, 'message' => 'Assignment ended successfully'];
        }

        return ['success' => false, 'message' => 'Failed to end assignment'];
    }

    public function updateSpecializations($trainerId, $specializations) {
        $trainerId = (int)$trainerId;

        // Start transaction
        $this->db->query("START TRANSACTION");

        try {
            // Delete existing specializations
            $query = "DELETE FROM trainer_specializations WHERE trainer_id = $trainerId";
            $this->db->query($query);

            // Insert new specializations
            foreach ($specializations as $specialization) {
                $spec = $this->db->escape_string($specialization);
                $query = "INSERT INTO trainer_specializations (trainer_id, specialization)
                         VALUES ($trainerId, '$spec')";
                if (!$this->db->query($query)) {
                    throw new Exception("Failed to add specialization: $spec");
                }
            }

            $this->db->query("COMMIT");
            return ['success' => true, 'message' => 'Specializations updated successfully'];
        } catch (Exception $e) {
            $this->db->query("ROLLBACK");
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new TrainerController();
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'assign_member':
            echo json_encode($controller->assignMember($_POST));
            break;
        case 'end_assignment':
            echo json_encode($controller->endAssignment($_POST['assignment_id']));
            break;
        case 'update_specializations':
            echo json_encode($controller->updateSpecializations(
                $_POST['trainer_id'],
                $_POST['specializations'] ?? []
            ));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}
?>
