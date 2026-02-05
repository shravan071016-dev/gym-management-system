<?php
session_start();
include('../dbcon.php');
include('session.php');

// Get plan ID from URL
$plan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get plan details
$plan_query = "SELECT * FROM membership_plans WHERE plan_id = $plan_id";
$plan_result = mysqli_query($con, $plan_query);
$plan = mysqli_fetch_assoc($plan_result);

if (!$plan) {
    $_SESSION['error_msg'] = "Plan not found!";
    header("Location: manage-membership-plans.php");
    exit();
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
<?php $page='manage-plans'; include 'includes/sidebar.php'?>
<!--sidebar-menu-->

<div id="content">
    <div id="content-header">
        <div id="breadcrumb">
            <a href="index.php" title="Go to Home" class="tip-bottom"><i class="fas fa-home"></i> Home</a>
            <a href="manage-membership-plans.php">Manage Plans</a>
            <a href="#" class="current">Edit Plan</a>
        </div>
        <h1>Edit Membership Plan</h1>
    </div>
    <div class="container-fluid">
        <hr>
        <div class="row-fluid">
            <div class="span12">
                <div class="widget-box">
                    <div class="widget-title">
                        <span class="icon"><i class="fas fa-edit"></i></span>
                        <h5>Edit Plan Details</h5>
                    </div>
                    <div class="widget-content nopadding">
                        <form action="process-membership-plan.php" method="post" class="form-horizontal">
                            <input type="hidden" name="plan_id" value="<?php echo $plan_id; ?>">
                            
                            <div class="control-group">
                                <label class="control-label">Plan Name :</label>
                                <div class="controls">
                                    <input type="text" class="span11" name="plan_name" value="<?php echo htmlspecialchars($plan['plan_name']); ?>" required/>
                                </div>
                            </div>
                            
                            <div class="control-group">
                                <label class="control-label">Duration (Months) :</label>
                                <div class="controls">
                                    <input type="number" class="span11" name="duration_months" value="<?php echo $plan['duration_months']; ?>" required/>
                                </div>
                            </div>
                            
                            <div class="control-group">
                                <label class="control-label">Price :</label>
                                <div class="controls">
                                    <input type="number" step="0.01" class="span11" name="price" value="<?php echo $plan['price']; ?>" required/>
                                </div>
                            </div>
                            
                            <div class="control-group">
                                <label class="control-label">Description :</label>
                                <div class="controls">
                                    <textarea class="span11" name="description" required><?php echo htmlspecialchars($plan['description']); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="control-group">
                                <label class="control-label">Features :</label>
                                <div class="controls">
                                    <textarea class="span11" name="features" required><?php echo htmlspecialchars($plan['features']); ?></textarea>
                                    <span class="help-block">Enter each feature on a new line</span>
                                </div>
                            </div>
                            
                            <div class="control-group">
                                <label class="control-label">Status :</label>
                                <div class="controls">
                                    <select name="status" required>
                                        <option value="active" <?php echo $plan['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo $plan['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-success">Update Plan</button>
                                <a href="manage-membership-plans.php" class="btn btn-danger">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!--Footer-part-->
<?php include 'includes/footer.php'?>

<script src="../js/jquery.min.js"></script>
<script src="../js/jquery.ui.custom.js"></script>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/matrix.js"></script>

</body>
</html>
