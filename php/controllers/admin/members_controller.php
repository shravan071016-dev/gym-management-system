<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class MembersController {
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

    public function getMembers($filter = 'all') {
        $whereClause = "WHERE u.role = 'member'";
        if ($filter !== 'all') {
            $filter = $this->db->escape_string($filter);
            $whereClause .= " AND u.status = '$filter'";
        }

        $query = "SELECT u.*,
                        m.membership_id, m.start_date, m.end_date, m.status as membership_status,
                        mp.name as package_name,
                        t.user_id as trainer_id, t.first_name as trainer_first_name, 
                        t.last_name as trainer_last_name, t.profile_image as trainer_profile_image
                 FROM users u
                 LEFT JOIN memberships m ON u.user_id = m.user_id AND m.status = 'active'
                 LEFT JOIN membership_packages mp ON m.package_id = mp.package_id
                 LEFT JOIN trainer_assignments ta ON u.user_id = ta.member_id AND ta.status = 'active'
                 LEFT JOIN users t ON ta.trainer_id = t.user_id
                 $whereClause
                 ORDER BY u.created_at DESC";

        $result = $this->db->query($query);
        $members = [];

        while ($row = $result->fetch_assoc()) {
            $member = [
                'user_id' => $row['user_id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'phone' => $row['phone'],
                'profile_image' => $row['profile_image'],
                'status' => $row['status'],
                'created_at' => $row['created_at']
            ];

            if ($row['membership_id']) {
                $member['membership'] = [
                    'membership_id' => $row['membership_id'],
                    'package_name' => $row['package_name'],
                    'start_date' => $row['start_date'],
                    'end_date' => $row['end_date'],
                    'status' => $row['membership_status']
                ];
            }

            if ($row['trainer_id']) {
                $member['trainer'] = [
                    'user_id' => $row['trainer_id'],
                    'first_name' => $row['trainer_first_name'],
                    'last_name' => $row['trainer_last_name'],
                    'profile_image' => $row['trainer_profile_image']
                ];
            }

            $members[] = $member;
        }

        return $members;
    }

    public function getTrainers() {
        $query = "SELECT user_id, first_name, last_name FROM users 
                 WHERE role = 'trainer' AND status = 'active'
                 ORDER BY first_name, last_name";
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function addMember($data) {
        // Validate required fields
        $requiredFields = ['username', 'email', 'password', 'first_name', 'last_name', 'phone'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field $field is required"];
            }
        }

        // Check if username or email already exists
        $username = $this->db->escape_string($data['username']);
        $email = $this->db->escape_string($data['email']);
        $query = "SELECT user_id FROM users WHERE username = '$username' OR email = '$email'";
        $result = $this->db->query($query);
        if ($result->num_rows > 0) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }

        // Handle profile image upload if present
        $profileImage = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $profileImage = $this->handleImageUpload($_FILES['profile_image']);
            if (!$profileImage['success']) {
                return $profileImage;
            }
            $profileImage = $profileImage['path'];
        }

        // Insert new member
        $password = password_hash($data['password'], PASSWORD_DEFAULT);
        $firstName = $this->db->escape_string($data['first_name']);
        $lastName = $this->db->escape_string($data['last_name']);
        $phone = $this->db->escape_string($data['phone']);

        $query = "INSERT INTO users (username, password, email, role, first_name, last_name, phone, profile_image, status)
                 VALUES ('$username', '$password', '$email', 'member', '$firstName', '$lastName', '$phone', " .
                 ($profileImage ? "'$profileImage'" : "NULL") . ", 'active')";

        if ($this->db->query($query)) {
            return ['success' => true, 'message' => 'Member added successfully'];
        }

        return ['success' => false, 'message' => 'Failed to add member'];
    }

    public function approveMember($userId) {
        $userId = (int)$userId;
        $query = "UPDATE users SET status = 'active' WHERE user_id = $userId AND role = 'member'";
        
        if ($this->db->query($query)) {
            // Send notification to member
            $notificationQuery = "INSERT INTO notifications (user_id, title, message, type)
                                VALUES ($userId, 'Account Approved', 
                                'Your membership account has been approved. You can now log in.', 'general')";
            $this->db->query($notificationQuery);
            
            return ['success' => true, 'message' => 'Member approved successfully'];
        }

        return ['success' => false, 'message' => 'Failed to approve member'];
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
    $controller = new MembersController();
    
    if (isset($_POST['action']) && $_POST['action'] === 'approve') {
        echo json_encode($controller->approveMember($_POST['user_id']));
    } else {
        echo json_encode($controller->addMember($_POST));
    }
    exit;
}
?>
