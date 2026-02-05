-- Create database
CREATE DATABASE IF NOT EXISTS gym_management;
USE gym_management;

-- Users table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'trainer', 'member') NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(15),
    profile_image VARCHAR(255),
    status ENUM('pending', 'active', 'inactive') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Membership packages table
CREATE TABLE membership_packages (
    package_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    duration INT NOT NULL, -- Duration in months
    price DECIMAL(10,2) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Memberships table
CREATE TABLE memberships (
    membership_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    package_id INT,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (package_id) REFERENCES membership_packages(package_id)
);

-- Payments table
CREATE TABLE payments (
    payment_id INT PRIMARY KEY AUTO_INCREMENT,
    membership_id INT,
    amount DECIMAL(10,2) NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    payment_type ENUM('full', 'partial') NOT NULL,
    payment_method ENUM('cash', 'card', 'upi') NOT NULL,
    payment_status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    receipt_number VARCHAR(50) UNIQUE,
    notes TEXT,
    FOREIGN KEY (membership_id) REFERENCES memberships(membership_id)
);

-- Trainer assignments table
CREATE TABLE trainer_assignments (
    assignment_id INT PRIMARY KEY AUTO_INCREMENT,
    trainer_id INT,
    member_id INT,
    start_date DATE NOT NULL,
    end_date DATE,
    status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trainer_id) REFERENCES users(user_id),
    FOREIGN KEY (member_id) REFERENCES users(user_id)
);

-- Attendance table
CREATE TABLE attendance (
    attendance_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    check_in DATETIME NOT NULL,
    check_out DATETIME,
    marked_by INT, -- ID of trainer/admin who marked the attendance
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (marked_by) REFERENCES users(user_id)
);

-- Announcements table
CREATE TABLE announcements (
    announcement_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    created_by INT,
    priority ENUM('low', 'medium', 'high') DEFAULT 'medium',
    start_date DATE,
    end_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(user_id)
);

-- Trainer salary table
CREATE TABLE trainer_salary (
    salary_id INT PRIMARY KEY AUTO_INCREMENT,
    trainer_id INT,
    amount DECIMAL(10,2) NOT NULL,
    month DATE NOT NULL,
    payment_status ENUM('pending', 'paid') DEFAULT 'pending',
    payment_date TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (trainer_id) REFERENCES users(user_id)
);

-- Notifications table
CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('membership_expiry', 'payment_due', 'announcement', 'general') NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Insert default admin user
INSERT INTO users (username, password, email, role, first_name, last_name, status)
VALUES ('admin', '$2y$10$YourHashedPasswordHere', 'admin@gym.com', 'admin', 'Admin', 'User', 'active');

-- Insert sample membership packages
INSERT INTO membership_packages (name, description, duration, price) VALUES
('Basic Monthly', 'Access to basic gym facilities', 1, 1000.00),
('Premium Quarterly', 'Access to all facilities including pool', 3, 3500.00),
('Elite Annual', 'Full access with personal trainer sessions', 12, 12000.00);
