<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class AlertController {
    private $db;
    private $auth;

    public function __construct() {
        $this->db = new Database();
        $this->db->connect();
        $this->auth = new Auth($this->db);
    }

    public function checkExpiringMemberships() {
        // Get memberships expiring in the next 30 days
        $query = "SELECT m.*, 
                        u.user_id, u.first_name, u.last_name, u.email,
                        mp.name as package_name,
                        DATEDIFF(m.end_date, CURRENT_DATE) as days_remaining
                 FROM memberships m
                 JOIN users u ON m.user_id = u.user_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE m.status = 'active'
                 AND m.end_date BETWEEN CURRENT_DATE 
                 AND DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY)
                 AND NOT EXISTS (
                     SELECT 1 FROM notifications n
                     WHERE n.user_id = u.user_id
                     AND n.type = 'membership_expiry'
                     AND n.reference_id = m.membership_id
                     AND n.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
                 )
                 ORDER BY m.end_date";

        $result = $this->db->query($query);
        $expiringMemberships = $result->fetch_all(MYSQLI_ASSOC);

        foreach ($expiringMemberships as $membership) {
            $this->createExpiryAlert($membership);
        }

        return count($expiringMemberships);
    }

    private function createExpiryAlert($membership) {
        $userId = (int)$membership['user_id'];
        $membershipId = (int)$membership['membership_id'];
        $daysRemaining = (int)$membership['days_remaining'];

        // Create notification for member
        $title = "Membership Expiry Alert";
        $message = "Your {$membership['package_name']} membership will expire in $daysRemaining days. " . 
                  "Please renew your membership to continue enjoying our services.";

        $query = "INSERT INTO notifications (user_id, title, message, type, reference_id, priority)
                 VALUES ($userId, 
                         '{$this->db->escape_string($title)}',
                         '{$this->db->escape_string($message)}',
                         'membership_expiry',
                         $membershipId,
                         'high')";
        $this->db->query($query);

        // Create notification for admin
        $adminMessage = "Membership for {$membership['first_name']} {$membership['last_name']} " .
                       "will expire in $daysRemaining days.";

        $query = "INSERT INTO notifications (user_id, title, message, type, reference_id, priority)
                 SELECT user_id, 
                        '{$this->db->escape_string($title)}',
                        '{$this->db->escape_string($adminMessage)}',
                        'membership_expiry_admin',
                        $membershipId,
                        'medium'
                 FROM users 
                 WHERE role = 'admin'";
        $this->db->query($query);

        // If membership expires in 7 days or less, send email alert
        if ($daysRemaining <= 7) {
            $this->sendExpiryEmail($membership);
        }
    }

    private function sendExpiryEmail($membership) {
        // Email content
        $to = $membership['email'];
        $subject = "Urgent: Your Gym Membership is Expiring Soon";
        
        $message = "Dear {$membership['first_name']},\n\n";
        $message .= "This is to inform you that your {$membership['package_name']} membership ";
        $message .= "at FitLife Gym will expire on " . date('d M Y', strtotime($membership['end_date'])) . ".\n\n";
        $message .= "To ensure uninterrupted access to our facilities and services, ";
        $message .= "please renew your membership before the expiry date.\n\n";
        $message .= "Benefits of renewing early:\n";
        $message .= "- Avoid interruption in your fitness routine\n";
        $message .= "- Maintain your progress and momentum\n";
        $message .= "- Keep your preferred trainer assignments\n\n";
        $message .= "Visit our gym or contact us to renew your membership.\n\n";
        $message .= "Best regards,\nFitLife Gym Team";

        // Email headers
        $headers = "From: noreply@fitlifegym.com\r\n";
        $headers .= "Reply-To: info@fitlifegym.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        // Send email
        mail($to, $subject, $message, $headers);
    }

    public function getExpiringMemberships($days = 30) {
        $days = (int)$days;
        
        $query = "SELECT m.*, 
                        u.first_name, u.last_name, u.email, u.phone,
                        mp.name as package_name,
                        DATEDIFF(m.end_date, CURRENT_DATE) as days_remaining,
                        (SELECT MAX(payment_date) FROM payments p 
                         WHERE p.membership_id = m.membership_id) as last_payment_date
                 FROM memberships m
                 JOIN users u ON m.user_id = u.user_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE m.status = 'active'
                 AND m.end_date BETWEEN CURRENT_DATE 
                 AND DATE_ADD(CURRENT_DATE, INTERVAL $days DAY)
                 ORDER BY m.end_date";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getExpiredMemberships() {
        $query = "SELECT m.*, 
                        u.first_name, u.last_name, u.email, u.phone,
                        mp.name as package_name,
                        DATEDIFF(CURRENT_DATE, m.end_date) as days_expired,
                        (SELECT MAX(payment_date) FROM payments p 
                         WHERE p.membership_id = m.membership_id) as last_payment_date
                 FROM memberships m
                 JOIN users u ON m.user_id = u.user_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE m.status = 'active'
                 AND m.end_date < CURRENT_DATE
                 ORDER BY m.end_date DESC";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getExpiryStats() {
        $stats = [
            'expiring_7_days' => 0,
            'expiring_30_days' => 0,
            'expired' => 0,
            'renewal_rate' => 0
        ];

        // Get counts for expiring memberships
        $query = "SELECT 
                    COUNT(CASE WHEN end_date BETWEEN CURRENT_DATE 
                              AND DATE_ADD(CURRENT_DATE, INTERVAL 7 DAY) THEN 1 END) as expiring_7_days,
                    COUNT(CASE WHEN end_date BETWEEN CURRENT_DATE 
                              AND DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY) THEN 1 END) as expiring_30_days,
                    COUNT(CASE WHEN end_date < CURRENT_DATE THEN 1 END) as expired
                 FROM memberships
                 WHERE status = 'active'";

        $result = $this->db->query($query);
        $counts = $result->fetch_assoc();
        
        $stats['expiring_7_days'] = $counts['expiring_7_days'];
        $stats['expiring_30_days'] = $counts['expiring_30_days'];
        $stats['expired'] = $counts['expired'];

        // Calculate renewal rate
        $query = "SELECT 
                    COUNT(*) as total_expired,
                    COUNT(CASE WHEN EXISTS (
                        SELECT 1 FROM memberships m2 
                        WHERE m2.user_id = m1.user_id 
                        AND m2.start_date > m1.end_date
                    ) THEN 1 END) as renewed
                 FROM memberships m1
                 WHERE m1.end_date BETWEEN DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY) 
                       AND CURRENT_DATE";

        $result = $this->db->query($query);
        $renewal = $result->fetch_assoc();
        
        $stats['renewal_rate'] = $renewal['total_expired'] > 0 ? 
            round(($renewal['renewed'] / $renewal['total_expired']) * 100, 1) : 0;

        return $stats;
    }
}

// Run expiry check if called via cron job
if (php_sapi_name() === 'cli') {
    $controller = new AlertController();
    $controller->checkExpiringMemberships();
}
?>
