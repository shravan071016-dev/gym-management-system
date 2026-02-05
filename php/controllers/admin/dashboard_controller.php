<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class DashboardController {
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

    public function getDashboardStats() {
        $stats = [
            'total_members' => $this->getTotalMembers(),
            'active_members' => $this->getActiveMemberships(),
            'total_trainers' => $this->getTotalTrainers(),
            'pending_approvals' => $this->getPendingApprovals(),
            'monthly_revenue' => $this->getMonthlyRevenue(),
            'expiring_memberships' => $this->getExpiringMemberships(),
            'recent_payments' => $this->getRecentPayments(),
            'attendance_stats' => $this->getAttendanceStats(),
        ];
        return $stats;
    }

    private function getTotalMembers() {
        $query = "SELECT COUNT(*) as count FROM users WHERE role = 'member'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['count'];
    }

    private function getActiveMemberships() {
        $query = "SELECT COUNT(*) as count FROM memberships WHERE status = 'active'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['count'];
    }

    private function getTotalTrainers() {
        $query = "SELECT COUNT(*) as count FROM users WHERE role = 'trainer' AND status = 'active'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['count'];
    }

    private function getPendingApprovals() {
        $query = "SELECT COUNT(*) as count FROM users WHERE status = 'pending'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['count'];
    }

    private function getMonthlyRevenue() {
        $query = "SELECT SUM(amount) as total FROM payments 
                 WHERE MONTH(payment_date) = MONTH(CURRENT_DATE) 
                 AND YEAR(payment_date) = YEAR(CURRENT_DATE)
                 AND payment_status = 'completed'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['total'] ?? 0;
    }

    private function getExpiringMemberships() {
        $query = "SELECT u.first_name, u.last_name, m.end_date, mp.name as package_name
                 FROM memberships m
                 JOIN users u ON m.user_id = u.user_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE m.status = 'active' 
                 AND m.end_date BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY)
                 ORDER BY m.end_date ASC
                 LIMIT 5";
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function getRecentPayments() {
        $query = "SELECT p.payment_id, p.amount, p.payment_date, u.first_name, u.last_name, mp.name as package_name
                 FROM payments p
                 JOIN memberships m ON p.membership_id = m.membership_id
                 JOIN users u ON m.user_id = u.user_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE p.payment_status = 'completed'
                 ORDER BY p.payment_date DESC
                 LIMIT 5";
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    private function getAttendanceStats() {
        $query = "SELECT COUNT(*) as count, DATE(check_in) as date
                 FROM attendance
                 WHERE check_in >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
                 GROUP BY DATE(check_in)
                 ORDER BY date DESC";
        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>
