<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class AttendanceController {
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

    public function markAttendance($data) {
        $userId = (int)$data['user_id'];
        $type = $this->db->escape_string($data['type']); // check_in or check_out
        $currentTime = date('Y-m-d H:i:s');
        $currentDate = date('Y-m-d');

        // Validate user exists and is active
        $query = "SELECT status FROM users WHERE user_id = $userId AND (role = 'member' OR role = 'trainer')";
        $result = $this->db->query($query);
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid user'];
        }
        
        $user = $result->fetch_assoc();
        if ($user['status'] !== 'active') {
            return ['success' => false, 'message' => 'User is not active'];
        }

        // For check-in, verify no open attendance record exists
        if ($type === 'check_in') {
            $query = "SELECT attendance_id FROM attendance 
                     WHERE user_id = $userId 
                     AND DATE(check_in) = '$currentDate'
                     AND check_out IS NULL";
            $result = $this->db->query($query);
            if ($result->num_rows > 0) {
                return ['success' => false, 'message' => 'User already checked in'];
            }

            $query = "INSERT INTO attendance (user_id, check_in) 
                     VALUES ($userId, '$currentTime')";
        } 
        // For check-out, update the existing open attendance record
        else {
            $query = "UPDATE attendance 
                     SET check_out = '$currentTime' 
                     WHERE user_id = $userId 
                     AND DATE(check_in) = '$currentDate'
                     AND check_out IS NULL";
        }

        if ($this->db->query($query)) {
            // Get the updated attendance record
            $query = "SELECT a.*, u.first_name, u.last_name, u.role
                     FROM attendance a
                     JOIN users u ON a.user_id = u.user_id
                     WHERE a.user_id = $userId 
                     AND DATE(a.check_in) = '$currentDate'";
            $result = $this->db->query($query);
            $attendance = $result->fetch_assoc();

            return [
                'success' => true,
                'message' => "Successfully marked $type",
                'attendance' => $attendance
            ];
        }

        return ['success' => false, 'message' => "Failed to mark $type"];
    }

    public function getAttendanceStats() {
        $currentDate = date('Y-m-d');
        
        // Get today's attendance count
        $query = "SELECT 
                    COUNT(DISTINCT CASE WHEN role = 'member' THEN a.user_id END) as members_present,
                    COUNT(DISTINCT CASE WHEN role = 'trainer' THEN a.user_id END) as trainers_present
                 FROM attendance a
                 JOIN users u ON a.user_id = u.user_id
                 WHERE DATE(check_in) = '$currentDate'";
        $result = $this->db->query($query);
        $todayStats = $result->fetch_assoc();

        // Get total active members and trainers
        $query = "SELECT 
                    COUNT(CASE WHEN role = 'member' THEN 1 END) as total_members,
                    COUNT(CASE WHEN role = 'trainer' THEN 1 END) as total_trainers
                 FROM users 
                 WHERE status = 'active'
                 AND (role = 'member' OR role = 'trainer')";
        $result = $this->db->query($query);
        $totalStats = $result->fetch_assoc();

        return [
            'members_present' => $todayStats['members_present'],
            'trainers_present' => $todayStats['trainers_present'],
            'total_members' => $totalStats['total_members'],
            'total_trainers' => $totalStats['total_trainers'],
            'member_attendance_rate' => $totalStats['total_members'] ? 
                round(($todayStats['members_present'] / $totalStats['total_members']) * 100, 1) : 0,
            'trainer_attendance_rate' => $totalStats['total_trainers'] ? 
                round(($todayStats['trainers_present'] / $totalStats['total_trainers']) * 100, 1) : 0
        ];
    }

    public function getAttendanceList($filters = []) {
        $where = ['1=1'];
        $params = [];

        // Apply date filter
        if (!empty($filters['date'])) {
            $date = $this->db->escape_string($filters['date']);
            $where[] = "DATE(a.check_in) = '$date'";
        } else {
            $where[] = "DATE(a.check_in) = CURDATE()";
        }

        // Apply role filter
        if (!empty($filters['role'])) {
            $role = $this->db->escape_string($filters['role']);
            $where[] = "u.role = '$role'";
        }

        // Apply status filter (checked_in, checked_out)
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'checked_in') {
                $where[] = "a.check_out IS NULL";
            } else if ($filters['status'] === 'checked_out') {
                $where[] = "a.check_out IS NOT NULL";
            }
        }

        $whereClause = implode(' AND ', $where);

        $query = "SELECT a.*, 
                        u.first_name, u.last_name, u.role,
                        TIMESTAMPDIFF(MINUTE, a.check_in, 
                            COALESCE(a.check_out, CURRENT_TIMESTAMP)) as duration_minutes
                 FROM attendance a
                 JOIN users u ON a.user_id = u.user_id
                 WHERE $whereClause
                 ORDER BY a.check_in DESC";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getUserAttendance($userId, $startDate = null, $endDate = null) {
        $userId = (int)$userId;
        
        $where = ["a.user_id = $userId"];
        
        if ($startDate) {
            $startDate = $this->db->escape_string($startDate);
            $where[] = "DATE(a.check_in) >= '$startDate'";
        }
        
        if ($endDate) {
            $endDate = $this->db->escape_string($endDate);
            $where[] = "DATE(a.check_in) <= '$endDate'";
        }

        $whereClause = implode(' AND ', $where);

        $query = "SELECT a.*, 
                        TIMESTAMPDIFF(MINUTE, a.check_in, 
                            COALESCE(a.check_out, CURRENT_TIMESTAMP)) as duration_minutes
                 FROM attendance a
                 WHERE $whereClause
                 ORDER BY a.check_in DESC";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getMonthlyAttendanceReport($month = null, $year = null) {
        if (!$month) $month = date('m');
        if (!$year) $year = date('Y');

        $month = (int)$month;
        $year = (int)$year;

        $query = "SELECT 
                    DATE(check_in) as date,
                    COUNT(DISTINCT CASE WHEN u.role = 'member' THEN a.user_id END) as members_count,
                    COUNT(DISTINCT CASE WHEN u.role = 'trainer' THEN a.user_id END) as trainers_count
                 FROM attendance a
                 JOIN users u ON a.user_id = u.user_id
                 WHERE MONTH(check_in) = $month AND YEAR(check_in) = $year
                 GROUP BY DATE(check_in)
                 ORDER BY date";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getActiveUsers() {
        $query = "SELECT user_id, first_name, last_name, role 
                 FROM users 
                 WHERE status = 'active' 
                 AND (role = 'member' OR role = 'trainer')
                 ORDER BY role, first_name, last_name";
        
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new AttendanceController();
    echo json_encode($controller->markAttendance($_POST));
    exit;
}
?>
