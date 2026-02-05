<?php
session_start();
//the isset function to check username is already loged in and stored on the session
if(!isset($_SESSION['user_id'])){
    header('location:../index.php');	
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Gym System Admin</title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="../css/bootstrap.min.css" />
    <link rel="stylesheet" href="../css/bootstrap-responsive.min.css" />
    <link rel="stylesheet" href="../css/matrix-style.css" />
    <link rel="stylesheet" href="../css/matrix-media.css" />
    <link href="../font-awesome/css/fontawesome.css" rel="stylesheet" />
    <link href="../font-awesome/css/all.css" rel="stylesheet" />
    <link href='http://fonts.googleapis.com/css?family=Open+Sans:400,700,800' rel='stylesheet' type='text/css'>
</head>
<body>

<!--Header-part-->
<div id="header">
    <h1><a href="dashboard.html">Gym Admin</a></h1>
</div>

<!--top-Header-menu-->
<?php include 'includes/topheader.php'?>
<!--close-top-Header-menu-->

<!--sidebar-menu-->
<?php $page='expiring-memberships'; include 'includes/sidebar.php'?>
<!--sidebar-menu-->

<div id="content">
    <div id="content-header">
        <div id="breadcrumb">
            <a href="index.php" title="Go to Home" class="tip-bottom"><i class="fas fa-home"></i> Home</a>
            <a href="#" class="current">Expiring Memberships</a>
        </div>
        <h1>Expiring Memberships</h1>
    </div>
    <div class="container-fluid">
        <hr>
        <div class="row-fluid">
            <div class="span12">
                <div class="widget-box">
                    <div class="widget-title">
                        <span class="icon"><i class="fas fa-clock"></i></span>
                        <h5>Memberships Expiring Soon</h5>
                    </div>
                    <div class="widget-content nopadding">
                        <table class="table table-bordered table-striped data-table">
                            <thead>
                                <tr>
                                    <th>Member Name</th>
                                    <th>Contact</th>
                                    <th>Current Plan</th>
                                    <th>Start Date</th>
                                    <th>End Date</th>
                                    <th>Days Left</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $query = "SELECT m.*, mp.plan_name,
                                         DATEDIFF(m.membership_end_date, CURDATE()) as days_left
                                         FROM members m
                                         LEFT JOIN membership_plans mp ON m.membership_plan_id = mp.plan_id
                                         WHERE m.status = 'Active'
                                         AND m.membership_end_date BETWEEN CURDATE() 
                                         AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                                         ORDER BY m.membership_end_date ASC";
                                $result = mysqli_query($con, $query);
                                
                                while ($row = mysqli_fetch_array($result)) {
                                    $days_left = $row['days_left'];
                                    $status_class = '';
                                    if ($days_left <= 7) {
                                        $status_class = 'label label-important';
                                    } else if ($days_left <= 15) {
                                        $status_class = 'label label-warning';
                                    } else {
                                        $status_class = 'label label-info';
                                    }

                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['fullname']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['contact']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['plan_name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['membership_start_date']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['membership_end_date']) . "</td>";
                                    echo "<td><span class='$status_class'>" . $days_left . " days</span></td>";
                                    echo "<td>
                                            <a href='renew-membership.php?id=" . $row['user_id'] . "' class='btn btn-success btn-mini'>Renew</a>
                                            <a href='send-reminder.php?id=" . $row['user_id'] . "' class='btn btn-info btn-mini'>Send Reminder</a>
                                          </td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../js/jquery.min.js"></script>
<script src="../js/jquery.ui.custom.js"></script>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/jquery.dataTables.min.js"></script>
<script src="../js/matrix.js"></script>
<script src="../js/matrix.tables.js"></script>

</body>
</html>
