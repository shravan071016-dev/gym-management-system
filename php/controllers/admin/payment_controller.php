<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class PaymentController {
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

    public function processPayment($data) {
        // Validate required fields
        $requiredFields = ['membership_id', 'amount', 'payment_type', 'payment_method'];
        foreach ($requiredFields as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'message' => "Field $field is required"];
            }
        }

        $membershipId = (int)$data['membership_id'];
        $amount = (float)$data['amount'];
        $paymentType = $this->db->escape_string($data['payment_type']);
        $paymentMethod = $this->db->escape_string($data['payment_method']);
        $notes = !empty($data['notes']) ? $this->db->escape_string($data['notes']) : '';

        // Generate unique receipt number (YYYYMMDD-RANDOM)
        $receiptNumber = date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

        // Start transaction
        $this->db->query("START TRANSACTION");

        try {
            // Insert payment record
            $query = "INSERT INTO payments (membership_id, amount, payment_type, payment_method, 
                                         payment_status, receipt_number, notes)
                     VALUES ($membershipId, $amount, '$paymentType', '$paymentMethod', 
                            'completed', '$receiptNumber', '$notes')";

            if (!$this->db->query($query)) {
                throw new Exception("Failed to insert payment record");
            }

            $paymentId = $this->db->insert_id;

            // If this is a full payment, update membership status
            if ($paymentType === 'full') {
                $query = "UPDATE memberships SET status = 'active' 
                         WHERE membership_id = $membershipId";
                if (!$this->db->query($query)) {
                    throw new Exception("Failed to update membership status");
                }
            }

            // Add notification for the member
            $query = "INSERT INTO notifications (user_id, title, message, type)
                     SELECT m.user_id,
                            'Payment Received',
                            CONCAT('Your payment of ₹', $amount, ' has been received. Receipt: ', '$receiptNumber'),
                            'payment_due'
                     FROM memberships m
                     WHERE m.membership_id = $membershipId";
            $this->db->query($query);

            $this->db->query("COMMIT");
            return [
                'success' => true,
                'message' => 'Payment processed successfully',
                'payment_id' => $paymentId,
                'receipt_number' => $receiptNumber
            ];
        } catch (Exception $e) {
            $this->db->query("ROLLBACK");
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function getPaymentDetails($paymentId) {
        $paymentId = (int)$paymentId;
        
        $query = "SELECT p.*, m.start_date, m.end_date,
                        mp.name as package_name, mp.price as package_price,
                        u.first_name, u.last_name, u.email, u.phone,
                        (SELECT SUM(amount) FROM payments 
                         WHERE membership_id = m.membership_id) as total_paid
                 FROM payments p
                 JOIN memberships m ON p.membership_id = m.membership_id
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 JOIN users u ON m.user_id = u.user_id
                 WHERE p.payment_id = $paymentId";

        $result = $this->db->query($query);
        if ($result->num_rows === 0) {
            return null;
        }

        $payment = $result->fetch_assoc();
        $payment['balance'] = $payment['package_price'] - $payment['total_paid'];
        
        return $payment;
    }

    public function getMembershipPayments($membershipId) {
        $membershipId = (int)$membershipId;
        
        $query = "SELECT p.*, u.first_name as processed_by_first_name, u.last_name as processed_by_last_name
                 FROM payments p
                 LEFT JOIN users u ON p.processed_by = u.user_id
                 WHERE p.membership_id = $membershipId
                 ORDER BY p.payment_date DESC";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getPendingPayments() {
        $query = "SELECT m.membership_id, m.start_date, m.end_date,
                        mp.name as package_name, mp.price as package_price,
                        u.first_name, u.last_name,
                        (SELECT SUM(amount) FROM payments 
                         WHERE membership_id = m.membership_id) as total_paid
                 FROM memberships m
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 JOIN users u ON m.user_id = u.user_id
                 WHERE m.status = 'active'
                 HAVING total_paid < package_price OR total_paid IS NULL
                 ORDER BY m.start_date DESC";

        $result = $this->db->query($query);
        $pendingPayments = $result->fetch_all(MYSQLI_ASSOC);

        foreach ($pendingPayments as &$payment) {
            $payment['balance'] = $payment['package_price'] - ($payment['total_paid'] ?? 0);
        }

        return $pendingPayments;
    }

    public function getPaymentStats() {
        $stats = [
            'today' => $this->getDailyRevenue(),
            'this_month' => $this->getMonthlyRevenue(),
            'pending_amount' => $this->getPendingAmount(),
            'recent_transactions' => $this->getRecentTransactions()
        ];
        return $stats;
    }

    private function getDailyRevenue() {
        $query = "SELECT SUM(amount) as total 
                 FROM payments 
                 WHERE DATE(payment_date) = CURDATE() 
                 AND payment_status = 'completed'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['total'] ?? 0;
    }

    private function getMonthlyRevenue() {
        $query = "SELECT SUM(amount) as total 
                 FROM payments 
                 WHERE MONTH(payment_date) = MONTH(CURRENT_DATE)
                 AND YEAR(payment_date) = YEAR(CURRENT_DATE)
                 AND payment_status = 'completed'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['total'] ?? 0;
    }

    private function getPendingAmount() {
        $query = "SELECT SUM(mp.price - IFNULL(
                    (SELECT SUM(amount) FROM payments 
                     WHERE membership_id = m.membership_id 
                     AND payment_status = 'completed'), 0)
                 ) as total
                 FROM memberships m
                 JOIN membership_packages mp ON m.package_id = mp.package_id
                 WHERE m.status = 'active'";
        $result = $this->db->query($query);
        return $result->fetch_assoc()['total'] ?? 0;
    }

    private function getRecentTransactions() {
        $query = "SELECT p.*, u.first_name, u.last_name,
                        mp.name as package_name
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
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new PaymentController();
    echo json_encode($controller->processPayment($_POST));
    exit;
}
?>
