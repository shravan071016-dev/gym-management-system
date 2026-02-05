<?php
session_start();

class Auth {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function login($username, $password) {
        $username = $this->db->escape_string($username);
        $query = "SELECT user_id, password, role, status FROM users WHERE username = '$username'";
        $result = $this->db->query($query);
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] != 'active') {
                return ['success' => false, 'message' => 'Account is not active'];
            }
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];
                return ['success' => true, 'role' => $user['role']];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    
    public function register($userData) {
        $username = $this->db->escape_string($userData['username']);
        $email = $this->db->escape_string($userData['email']);
        $password = password_hash($userData['password'], PASSWORD_DEFAULT);
        $firstName = $this->db->escape_string($userData['first_name']);
        $lastName = $this->db->escape_string($userData['last_name']);
        $phone = $this->db->escape_string($userData['phone']);
        
        $query = "INSERT INTO users (username, password, email, role, first_name, last_name, phone)
                 VALUES ('$username', '$password', '$email', 'member', '$firstName', '$lastName', '$phone')";
                 
        return $this->db->query($query);
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function getCurrentUser() {
        if ($this->isLoggedIn()) {
            $userId = $_SESSION['user_id'];
            $query = "SELECT * FROM users WHERE user_id = $userId";
            $result = $this->db->query($query);
            return $result->fetch_assoc();
        }
        return null;
    }
    
    public function hasRole($role) {
        return isset($_SESSION['role']) && $_SESSION['role'] == $role;
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
}
?>
