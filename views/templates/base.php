<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/Auth.php';

$db = new Database();
$db->connect();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header('Location: /gym/index.php');
    exit();
}

$currentUser = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gym Management System - <?php echo $pageTitle ?? 'Dashboard'; ?></title>
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <link href="/gym/css/style.css" rel="stylesheet">
    <?php if (isset($additionalCss)) echo $additionalCss; ?>
</head>
<body>
    <div class="wrapper d-flex">
        <!-- Sidebar -->
        <nav id="sidebar" class="sidebar">
            <div class="sidebar-header">
                <h3>GYM MS</h3>
                <div class="profile-section">
                    <img src="<?php echo $currentUser['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                         class="profile-img" alt="Profile">
                    <div class="profile-info">
                        <span class="name"><?php echo $currentUser['first_name'] . ' ' . $currentUser['last_name']; ?></span>
                        <span class="role"><?php echo ucfirst($currentUser['role']); ?></span>
                    </div>
                </div>
            </div>

            <ul class="list-unstyled components">
                <?php include "sidebar_{$currentUser['role']}.php"; ?>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content" class="content">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-light">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn">
                        <i class="bx bx-menu"></i>
                    </button>

                    <div class="ms-auto d-flex align-items-center">
                        <div class="notifications dropdown me-3">
                            <button class="btn position-relative" type="button" id="notificationsDropdown" 
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bx bx-bell"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                    <span class="unread-count">0</span>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown">
                                <div class="notifications-container">
                                    <!-- Notifications will be loaded here -->
                                </div>
                            </ul>
                        </div>

                        <div class="user-menu dropdown">
                            <button class="btn dropdown-toggle" type="button" id="userMenuDropdown" 
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="<?php echo $currentUser['profile_image'] ?? '/gym/assets/images/default-avatar.png'; ?>" 
                                     class="avatar" alt="Avatar">
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuDropdown">
                                <li><a class="dropdown-item" href="/gym/views/profile.php">Profile</a></li>
                                <li><a class="dropdown-item" href="/gym/views/change-password.php">Change Password</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/gym/php/controllers/logout_controller.php">Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="container-fluid py-4">
                <?php if (isset($pageContent)) echo $pageContent; ?>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="/gym/js/main.js"></script>
    <?php if (isset($additionalJs)) echo $additionalJs; ?>
</body>
</html>
