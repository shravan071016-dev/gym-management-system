<?php
include('../dbcon.php');

// Count active memberships
$active_query = "SELECT COUNT(*) as count FROM members WHERE status = 'Active'";
$active_result = mysqli_query($con, $active_query);
$active_count = mysqli_fetch_assoc($active_result)['count'];

// Count expiring memberships (within next 30 days)
$expiring_query = "SELECT COUNT(*) as count FROM members 
                   WHERE status = 'Active' 
                   AND membership_end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
$expiring_result = mysqli_query($con, $expiring_query);
$expiring_count = mysqli_fetch_assoc($expiring_result)['count'];

// Total count to display
echo $active_count + $expiring_count;
?>
