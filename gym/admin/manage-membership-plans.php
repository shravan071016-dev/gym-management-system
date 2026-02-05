<?php
session_start();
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
<!--close-Header-part-->

<!--top-Header-menu-->
<?php include 'includes/topheader.php'?>
<!--close-top-Header-menu-->

<!--sidebar-menu-->
<?php $page='manage-membership-plan'; include 'includes/sidebar.php'?>
<!--sidebar-menu-->

<div id="content">
    <div id="content-header">
        <div id="breadcrumb"> <a href="index.php" title="Go to Home" class="tip-bottom"><i class="fas fa-home"></i> Home</a> <a href="manage-membership-plans.php" class="current">Manage Membership Plans</a> </div>
        <h1>Membership Plans</h1>
    </div>
    <div class="container-fluid">
        <hr>
        <div class="row-fluid">
            <div class="span12">
                <div class="widget-box">
                    <div class="widget-title">
                        <span class="icon"><i class="fas fa-th"></i></span>
                        <h5>Membership Plans</h5>
                        <span class="label label-info">Actions</span>
                    </div>

                    <!-- Add New Plan Button -->
                    <div class="widget-content nopadding">
                        <div class="float-right" style="padding: 15px;">
                            <button class="btn btn-info btn-large" data-toggle="modal" data-target="#addPlanModal">
                                <i class="fas fa-plus"></i> Add New Plan
                            </button>
                        </div>

                        <!-- Plans Table -->
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Plan Name</th>
                                    <th>Duration (Months)</th>
                                    <th>Price</th>
                                    <th>Description</th>
                                    <th>Features</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $qry = "SELECT * FROM membership_plans ORDER BY plan_id DESC";
                                $result = mysqli_query($con, $qry);
                                
                                while ($row = mysqli_fetch_array($result)) {
                                    echo "<tr>";
                                    echo "<td>" . htmlspecialchars($row['plan_name']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['duration_months']) . "</td>";
                                    echo "<td>$" . htmlspecialchars($row['price']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['description']) . "</td>";
                                    echo "<td>" . nl2br(htmlspecialchars($row['features'])) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                                    echo "<td>
                                            <button class='btn btn-primary btn-mini' onclick='editPlan(" . $row['plan_id'] . ")'><i class='fas fa-edit'></i></button>
                                            <button class='btn btn-danger btn-mini' onclick='deletePlan(" . $row['plan_id'] . ")'><i class='fas fa-trash'></i></button>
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

<!-- Add Plan Modal -->
<div id="addPlanModal" class="modal hide fade">
    <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">×</button>
        <h3>Add New Membership Plan</h3>
    </div>
    <div class="modal-body">
        <form id="addPlanForm" method="post" action="process-membership-plan.php">
            <div class="control-group">
                <label class="control-label">Plan Name:</label>
                <div class="controls">
                    <input type="text" name="plan_name" required>
                </div>
            </div>
            <div class="control-group">
                <label class="control-label">Duration (Months):</label>
                <div class="controls">
                    <input type="number" name="duration_months" required>
                </div>
            </div>
            <div class="control-group">
                <label class="control-label">Price:</label>
                <div class="controls">
                    <input type="number" step="0.01" name="price" required>
                </div>
            </div>
            <div class="control-group">
                <label class="control-label">Description:</label>
                <div class="controls">
                    <textarea name="description" required></textarea>
                </div>
            </div>
            <div class="control-group">
                <label class="control-label">Features:</label>
                <div class="controls">
                    <textarea name="features" required></textarea>
                </div>
            </div>
            <div class="control-group">
                <label class="control-label">Status:</label>
                <div class="controls">
                    <select name="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer">
        <button class="btn btn-default" data-dismiss="modal">Close</button>
        <button form="addPlanForm" type="submit" class="btn btn-primary">Save Plan</button>
    </div>
</div>

<script src="../js/jquery.min.js"></script>
<script src="../js/jquery.ui.custom.js"></script>
<script src="../js/bootstrap.min.js"></script>
<script src="../js/matrix.js"></script>

<script>
function editPlan(planId) {
    // Implement edit functionality
    window.location.href = 'edit-membership-plan.php?id=' + planId;
}

function deletePlan(planId) {
    if (confirm('Are you sure you want to delete this plan?')) {
        window.location.href = 'process-membership-plan.php?action=delete&id=' + planId;
    }
}
</script>

</body>
</html>
