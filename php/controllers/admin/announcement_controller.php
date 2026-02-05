<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../config/database.php';

class AnnouncementController {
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

    public function createAnnouncement($data) {
        $title = $this->db->escape_string($data['title']);
        $content = $this->db->escape_string($data['content']);
        $targetRole = $this->db->escape_string($data['target_role']);
        $priority = $this->db->escape_string($data['priority']);
        $validUntil = $this->db->escape_string($data['valid_until']);
        $createdBy = $this->auth->getCurrentUserId();

        // Start transaction
        $this->db->query("START TRANSACTION");

        try {
            // Create announcement
            $query = "INSERT INTO announcements (title, content, target_role, priority, 
                                               valid_until, created_by, status)
                     VALUES ('$title', '$content', '$targetRole', '$priority', 
                             '$validUntil', $createdBy, 'active')";
            
            if (!$this->db->query($query)) {
                throw new Exception("Failed to create announcement");
            }

            $announcementId = $this->db->insert_id;

            // Create notifications for target users
            $roleCondition = $targetRole === 'all' ? "(role = 'member' OR role = 'trainer')" : "role = '$targetRole'";
            $query = "INSERT INTO notifications (user_id, title, message, type, reference_id)
                     SELECT user_id, '$title', 
                            SUBSTRING('$content', 1, 255),
                            'announcement', $announcementId
                     FROM users
                     WHERE status = 'active' AND $roleCondition";

            if (!$this->db->query($query)) {
                throw new Exception("Failed to create notifications");
            }

            $this->db->query("COMMIT");
            return ['success' => true, 'message' => 'Announcement created successfully'];
        } catch (Exception $e) {
            $this->db->query("ROLLBACK");
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function updateAnnouncement($data) {
        $announcementId = (int)$data['announcement_id'];
        $title = $this->db->escape_string($data['title']);
        $content = $this->db->escape_string($data['content']);
        $priority = $this->db->escape_string($data['priority']);
        $validUntil = $this->db->escape_string($data['valid_until']);
        $status = $this->db->escape_string($data['status']);

        $query = "UPDATE announcements 
                 SET title = '$title',
                     content = '$content',
                     priority = '$priority',
                     valid_until = '$validUntil',
                     status = '$status',
                     updated_at = CURRENT_TIMESTAMP
                 WHERE announcement_id = $announcementId";

        if ($this->db->query($query)) {
            // Update related notifications if announcement is deactivated
            if ($status === 'inactive') {
                $query = "UPDATE notifications 
                         SET status = 'read'
                         WHERE type = 'announcement' 
                         AND reference_id = $announcementId
                         AND status = 'unread'";
                $this->db->query($query);
            }
            return ['success' => true, 'message' => 'Announcement updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update announcement'];
    }

    public function getAnnouncements($filters = []) {
        $where = ['1=1'];

        if (!empty($filters['status'])) {
            $status = $this->db->escape_string($filters['status']);
            $where[] = "a.status = '$status'";
        }

        if (!empty($filters['target_role'])) {
            $targetRole = $this->db->escape_string($filters['target_role']);
            $where[] = "a.target_role = '$targetRole'";
        }

        if (!empty($filters['priority'])) {
            $priority = $this->db->escape_string($filters['priority']);
            $where[] = "a.priority = '$priority'";
        }

        $whereClause = implode(' AND ', $where);

        $query = "SELECT a.*, 
                        u.first_name, u.last_name,
                        (SELECT COUNT(*) FROM notifications n 
                         WHERE n.type = 'announcement' 
                         AND n.reference_id = a.announcement_id 
                         AND n.status = 'unread') as unread_count
                 FROM announcements a
                 JOIN users u ON a.created_by = u.user_id
                 WHERE $whereClause
                 ORDER BY a.created_at DESC";

        $result = $this->db->query($query);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getAnnouncementDetails($announcementId) {
        $announcementId = (int)$announcementId;

        $query = "SELECT a.*, 
                        u.first_name, u.last_name,
                        (SELECT COUNT(*) FROM notifications n 
                         WHERE n.type = 'announcement' 
                         AND n.reference_id = a.announcement_id) as total_notifications,
                        (SELECT COUNT(*) FROM notifications n 
                         WHERE n.type = 'announcement' 
                         AND n.reference_id = a.announcement_id 
                         AND n.status = 'read') as read_count
                 FROM announcements a
                 JOIN users u ON a.created_by = u.user_id
                 WHERE a.announcement_id = $announcementId";

        $result = $this->db->query($query);
        if ($result->num_rows === 0) {
            return null;
        }

        return $result->fetch_assoc();
    }

    public function deleteAnnouncement($announcementId) {
        $announcementId = (int)$announcementId;

        // Start transaction
        $this->db->query("START TRANSACTION");

        try {
            // Delete related notifications
            $query = "DELETE FROM notifications 
                     WHERE type = 'announcement' 
                     AND reference_id = $announcementId";
            $this->db->query($query);

            // Delete announcement
            $query = "DELETE FROM announcements 
                     WHERE announcement_id = $announcementId";
            if (!$this->db->query($query)) {
                throw new Exception("Failed to delete announcement");
            }

            $this->db->query("COMMIT");
            return ['success' => true, 'message' => 'Announcement deleted successfully'];
        } catch (Exception $e) {
            $this->db->query("ROLLBACK");
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function getAnnouncementStats() {
        $query = "SELECT 
                    COUNT(*) as total_announcements,
                    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_announcements,
                    COUNT(CASE WHEN priority = 'high' THEN 1 END) as high_priority,
                    COUNT(CASE WHEN created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY) THEN 1 END) as recent_announcements
                 FROM announcements";

        $result = $this->db->query($query);
        return $result->fetch_assoc();
    }
}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new AnnouncementController();
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            echo json_encode($controller->createAnnouncement($_POST));
            break;
        case 'update':
            echo json_encode($controller->updateAnnouncement($_POST));
            break;
        case 'delete':
            echo json_encode($controller->deleteAnnouncement($_POST['announcement_id']));
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}
?>
