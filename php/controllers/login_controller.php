<?php
require_once '../../config/database.php';
require_once '../../includes/Auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
        exit;
    }
    
    $db = new Database();
    $db->connect();
    $auth = new Auth($db);
    
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        $redirect = '';
        switch ($result['role']) {
            case 'admin':
                $redirect = '../views/admin/dashboard.php';
                break;
            case 'trainer':
                $redirect = '../views/trainer/dashboard.php';
                break;
            case 'member':
                $redirect = '../views/member/dashboard.php';
                break;
        }
        echo json_encode(['success' => true, 'redirect' => $redirect]);
    } else {
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
