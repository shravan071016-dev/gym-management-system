<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class MemberDetailsController {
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

    public function getMemberDetails($userId) {
        $userId = (int)$userId;
        
        // Get basic user information
        $query = "SELECT * FROM users WHERE user_id = $userId AND role = 'member'";
        $result = $this->db->query($query);
        
        if ($result->num_rows === 0) {
            return null;
        }

        $member = $result->fetch_assoc();
        
        // Get current membership
        $member['membership'] = $this->getCurrentMembership($userId);
        
        // Get attendance history
        $member['attendance'] = $this->getAttendanceHistory($userId);
        
        // Get payment history
        $member['payments'] = $this->getPaymentHistory($userId);
        
        return $member;
    }

    private function getCurrentMembership($userId) {
        $query = "SELECT m.*, mp.name as package_name, 
                        t.user_id as trainer_id, t.first_name as trainer_first_name, 
                        t.last_name as trainer_last_name
                 FROM memberships m
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 LEFT JOIN trainer_assignments ta ON m.membership_id = ta.membership_id AND ta.status = 'active'
                 LEFT JOIN users t ON ta.trainer_id = t.user_id
                 WHERE m.user_id = $userId AND m.status = 'active'
                 ORDER BY m.start_date DESC LIMIT 1";
        
        $result = $this->db->query($query);
        
        if ($result->num_rows === 0) {
            return null;
        }

        $membership = $result->fetch_assoc();
        
        if ($membership['trainer_id']) {
            $membership['trainer'] = [
                'id' => $membership['trainer_id'],
                'name' => $membership['trainer_first_name'] . ' ' . $membership['trainer_last_name']
            ];
        }

        return $membership;
    }

    private function getAttendanceHistory($userId) {
        $query = "SELECT * FROM attendance 
                 WHERE user_id = $userId 
                 ORDER BY check_in DESC LIMIT 10";
        
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function getPaymentHistory($userId) {
        $query = "SELECT p.*, mp.name as package_name 
                 FROM payments p
                 JOIN memberships m ON p.membership_id = m.membership_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE m.user_id = $userId
                 ORDER BY p.payment_date DESC";
        
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getMembershipPackages() {
        $query = "SELECT * FROM membership_packages WHERE status = 'active' ORDER BY price";
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getTrainers() {
        $query = "SELECT user_id, first_name, last_name 
                 FROM users 
                 WHERE role = 'trainer' AND status = 'active'
                 ORDER BY first_name, last_name";
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function updateMember($data) {
        $userId = (int)$data['user_id'];
        $firstName = $this->db->escape_string($data['first_name']);
        $lastName = $this->db->escape_string($data['last_name']);
        $email = $this->db->escape_string($data['email']);
        $phone = $this->db->escape_string($data['phone']);

        // Check if email is already taken by another user
        $query = "SELECT user_id FROM users WHERE email = '$email' AND user_id != $userId";
        $result = $this->db->query($query);
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Email is already taken'];
        }

        // Handle profile image upload if present
        $profileImage = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $profileImage = $this->handleImageUpload($_FILES['profile_image']);
            if (!$profileImage['success']) {
                return $profileImage;
            }
            $profileImage = "'" . $profileImage['path'] . "'";
        }

        $query = "UPDATE users SET 
                    first_name = '$firstName',
                    last_name = '$lastName',
                    email = '$email',
                    phone = '$phone'" .
                    ($profileImage ? ", profile_image = $profileImage" : "") .
                 " WHERE user_id = $userId";

        if ($this->db->query($query)) {
            return ['success' => true, 'message' => 'Member updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update member'];
    }

    public function createMembership($data) {
        $userId = (int)$data['user_id'];
        $packageId = (int)$data['package_id'];
        $startDate = $this->db->escape_string($data['start_date']);
        $trainerId = !empty($data['trainer_id']) ? (int)$data['trainer_id'] : null;

        // Check if user already has an active membership
        $query = "SELECT membership_id FROM memberships 
                 WHERE user_id = $userId AND status = 'active'";
        $result = $this->db->query($query);
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Member already has an active membership'];
        }

        // Get package duration
        $query = "SELECT duration FROM membership_packages WHERE package_id = $packageId";
        $result = $this->db->query($query);
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid package selected'];
        }
        $duration = $result->fetch_assoc()['duration'];

        // Calculate end date
        $endDate = date('Y-m-d', strtotime($startDate . " + $duration months"));

        // Start transaction
        $this->db->query("START TRANSACTION");

        // Create membership
        $query = "INSERT INTO memberships (user_id, package_id, start_date, end_date, status)
                 VALUES ($userId, $packageId, '$startDate', '$endDate', 'active')";
        
        if (!$this->db->query($query)) {
            $this->db->query("ROLLBACK");
            return ['success' => false, 'message' => 'Failed to create membership'];
        }

        $membershipId = $this->db->insert_id;

        // Assign trainer if selected
        if ($trainerId) {
            $query = "INSERT INTO trainer_assignments (trainer_id, member_id, membership_id, start_date, status)
                     VALUES ($trainerId, $userId, $membershipId, '$startDate', 'active')";
            
            if (!$this->db->query($query)) {
                $this->db->query("ROLLBACK");
                return ['success' => false, 'message' => 'Failed to assign trainer'];
            }
        }

        $this->db->query("COMMIT");
        return ['success' => true, 'message' => 'Membership created successfully'];
    }

    public function updateMemberStatus($userId, $action) {
        $userId = (int)$userId;
        $status = $action === 'activate' ? 'active' : 'inactive';
        
        $query = "UPDATE users SET status = '$status' WHERE user_id = $userId AND role = 'member'";
        
        if ($this->db->query($query)) {
            return ['success' => true, 'message' => 'Member status updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update member status'];
    }

    private function handleImageUpload($file) {
        $targetDir = __DIR__ . '/../../../assets/images/profiles/';
        if (!file_exists($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $fileType = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fileName = uniqid() . '.' . $fileType;
        $targetPath = $targetDir . $fileName;

        // Validate file type
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($fileType, $allowedTypes)) {
            return ['success' => false, 'message' => 'Only JPG, JPEG, PNG & GIF files are allowed'];
        }

        // Validate file size (max 5MB)
        if ($file['size'] > 5000000) {
            return ['success' => false, 'message' => 'File is too large (max 5MB)'];
        }

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => true, 'path' => '/gym/assets/images/profiles/' . $fileName];
        }

        return ['success' => false, 'message' => 'Failed to upload image'];
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new MemberDetailsController();
    
    switch ($_POST['action']) {
        case 'edit':
            echo json_encode($controller->updateMember($_POST));
            break;
        case 'new_membership':
            echo json_encode($controller->createMembership($_POST));
            break;
        case 'activate':
        case 'deactivate':
            echo json_encode($controller->updateMemberStatus($_POST['user_id'], $_POST['action']));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}
?>
