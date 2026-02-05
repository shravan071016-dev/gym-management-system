<?php
session_start();
include('../dbcon.php');
include('session.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $fullname = mysqli_real_escape_string($con, $_POST['fullname']);
    $username = mysqli_real_escape_string($con, $_POST['username']);
    $password = md5($_POST['password']); // Consider using more secure password hashing
    $gender = mysqli_real_escape_string($con, $_POST['gender']);
    $contact = mysqli_real_escape_string($con, $_POST['contact']);
    $address = mysqli_real_escape_string($con, $_POST['address']);
    $services = mysqli_real_escape_string($con, $_POST['services']);
    $membership_plan_id = (int)$_POST['membership_plan_id'];

    // Get membership plan details
    $plan_query = "SELECT * FROM membership_plans WHERE plan_id = $membership_plan_id";
    $plan_result = mysqli_query($con, $plan_query);
    $plan = mysqli_fetch_assoc($plan_result);

    if ($plan) {
        // Calculate membership dates
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+{$plan['duration_months']} months"));
        
        // Begin transaction
        mysqli_begin_transaction($con);
        
        try {
            // Insert into members table
            $member_query = "INSERT INTO members (
                fullname, username, password, gender, contact, address, 
                services, membership_plan_id, membership_start_date, 
                membership_end_date, last_renewal_date, amount,
                dor, status
            ) VALUES (
                '$fullname', '$username', '$password', '$gender', '$contact', 
                '$address', '$services', $membership_plan_id, '$start_date', 
                '$end_date', '$start_date', {$plan['price']},
                '$start_date', 'Active'
            )";

            if (!mysqli_query($con, $member_query)) {
                throw new Exception("Error inserting member: " . mysqli_error($con));
            }

            $member_id = mysqli_insert_id($con);

            // Insert into membership_history
            $history_query = "INSERT INTO membership_history (
                member_id, plan_id, start_date, end_date, 
                amount_paid, payment_date, status
            ) VALUES (
                $member_id, $membership_plan_id, '$start_date', 
                '$end_date', {$plan['price']}, '$start_date', 'Active'
            )";

            if (!mysqli_query($con, $history_query)) {
                throw new Exception("Error inserting membership history: " . mysqli_error($con));
            }

            // Commit transaction
            mysqli_commit($con);
            $_SESSION['success_msg'] = "Member registered successfully with membership plan!";
            
        } catch (Exception $e) {
            // Rollback transaction on error
            mysqli_rollback($con);
            $_SESSION['error_msg'] = $e->getMessage();
        }
    } else {
        $_SESSION['error_msg'] = "Invalid membership plan selected!";
    }
}

// Redirect back to member entry page
header("Location: member-entry.php");
exit();
?>
