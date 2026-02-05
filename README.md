# Gym Management System

A comprehensive web-based Gym Management System with role-based access control and various features for gym administration.

## Features

- Role-based access (Admin, Trainer, Member)
- User registration with admin approval
- Secure authentication and session management
- Membership management
- Payment tracking and receipt generation
- Attendance tracking
- Trainer assignment
- Announcements system
- Automated membership expiry alerts
- Responsive dashboard for each role

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser

## Installation

1. Clone or download the repository to your web server directory
2. Create a MySQL database named 'gym_management'
3. Import the database schema from `database/gym_management.sql`
4. Configure the database connection in `config/database.php`
5. Ensure the web server has write permissions for the uploads directory
6. Access the application through your web browser

## Default Admin Login

- Username: admin
- Password: admin123 (change this immediately after first login)

## Security Features

- Password hashing using PHP's password_hash()
- SQL injection prevention
- XSS protection
- CSRF protection
- Session security
- Input validation and sanitization

## Directory Structure

```
gym_management/
├── assets/
│   └── images/
├── config/
│   └── database.php
├── css/
│   └── style.css
├── database/
│   └── gym_management.sql
├── includes/
│   └── Auth.php
├── js/
│   └── login.js
├── php/
│   ├── controllers/
│   └── models/
├── views/
│   ├── admin/
│   ├── trainer/
│   └── member/
└── index.php
```

## Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a new Pull Request

## License

This project is licensed under the MIT License - see the LICENSE file for details.
