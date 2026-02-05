<?php
require_once __DIR__ . '/../../php/controllers/admin/attendance_controller.php';

$controller = new AttendanceController();
$stats = $controller->getAttendanceStats();
$activeUsers = $controller->getActiveUsers();

// Get filters from query parameters
$filters = [
    'date' => $_GET['date'] ?? date('Y-m-d'),
    'role' => $_GET['role'] ?? '',
    'status' => $_GET['status'] ?? ''
];

$attendanceList = $controller->getAttendanceList($filters);

$pageTitle = "Attendance Management";
ob_start();
?>

<div class="container-fluid">
    <!-- Stats Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h5 class="mb-1"><?php echo $stats['members_present']; ?> / <?php echo $stats['total_members']; ?></h5>
                            <p class="text-muted mb-0">Members Present</p>
                        </div>
                        <div class="avatar avatar-sm bg-primary-subtle rounded">
                            <i class="bx bx-user"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-primary" style="width: <?php echo $stats['member_attendance_rate']; ?>%"></div>
                        </div>
                        <p class="text-muted mt-2 mb-0">Attendance Rate: <?php echo $stats['member_attendance_rate']; ?>%</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h5 class="mb-1"><?php echo $stats['trainers_present']; ?> / <?php echo $stats['total_trainers']; ?></h5>
                            <p class="text-muted mb-0">Trainers Present</p>
                        </div>
                        <div class="avatar avatar-sm bg-success-subtle rounded">
                            <i class="bx bx-user-voice"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $stats['trainer_attendance_rate']; ?>%"></div>
                        </div>
                        <p class="text-muted mt-2 mb-0">Attendance Rate: <?php echo $stats['trainer_attendance_rate']; ?>%</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="card-title mb-0 flex-grow-1">Quick Attendance</h5>
                        <div class="flex-shrink-0">
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#qrScannerModal">
                                <i class="bx bx-qr-scan"></i> Scan QR Code
                            </button>
                        </div>
                    </div>
                    <form id="quickAttendanceForm" class="row g-3">
                        <div class="col-md-6">
                            <select class="form-select" name="user_id" required>
                                <option value="">Select User</option>
                                <optgroup label="Members">
                                    <?php foreach ($activeUsers as $user): ?>
                                        <?php if ($user['role'] === 'member'): ?>
                                        <option value="<?php echo $user['user_id']; ?>">
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                        </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Trainers">
                                    <?php foreach ($activeUsers as $user): ?>
                                        <?php if ($user['role'] === 'trainer'): ?>
                                        <option value="<?php echo $user['user_id']; ?>">
                                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                        </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="type" required>
                                <option value="check_in">Check In</option>
                                <option value="check_out">Check Out</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">
                                Mark Attendance
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Attendance List -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h5 class="card-title mb-0">Attendance List</h5>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#monthlyReportModal">
                        <i class="bx bx-chart"></i> Monthly Report
                    </button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Filters -->
            <form id="filterForm" class="row g-3 mb-4">
                <div class="col-md-3">
                    <input type="date" class="form-control" name="date" 
                           value="<?php echo $filters['date']; ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="role">
                        <option value="">All Roles</option>
                        <option value="member" <?php echo $filters['role'] === 'member' ? 'selected' : ''; ?>>Members</option>
                        <option value="trainer" <?php echo $filters['role'] === 'trainer' ? 'selected' : ''; ?>>Trainers</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="status">
                        <option value="">All Status</option>
                        <option value="checked_in" <?php echo $filters['status'] === 'checked_in' ? 'selected' : ''; ?>>Checked In</option>
                        <option value="checked_out" <?php echo $filters['status'] === 'checked_out' ? 'selected' : ''; ?>>Checked Out</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">
                        Apply Filters
                    </button>
                </div>
            </form>

            <!-- Attendance Table -->
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Check In</th>
                            <th>Check Out</th>
                            <th>Duration</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendanceList as $attendance): ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($attendance['first_name'] . ' ' . $attendance['last_name']); ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $attendance['role'] === 'member' ? 'primary' : 'success'; ?>">
                                    <?php echo ucfirst($attendance['role']); ?>
                                </span>
                            </td>
                            <td><?php echo date('h:i A', strtotime($attendance['check_in'])); ?></td>
                            <td>
                                <?php 
                                if ($attendance['check_out']) {
                                    echo date('h:i A', strtotime($attendance['check_out']));
                                } else {
                                    echo '<span class="text-warning">Not checked out</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                $hours = floor($attendance['duration_minutes'] / 60);
                                $minutes = $attendance['duration_minutes'] % 60;
                                echo $hours . 'h ' . $minutes . 'm';
                                ?>
                            </td>
                            <td>
                                <?php if ($attendance['check_out']): ?>
                                <span class="badge bg-success">Completed</span>
                                <?php else: ?>
                                <span class="badge bg-warning">In Progress</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Report Modal -->
<div class="modal fade" id="monthlyReportModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Monthly Attendance Report</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <select class="form-select" id="reportMonth">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $i === (int)date('m') ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <select class="form-select" id="reportYear">
                            <?php for ($i = (int)date('Y'); $i >= (int)date('Y')-2; $i--): ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div id="monthlyReportChart"></div>
            </div>
        </div>
    </div>
</div>

<!-- QR Scanner Modal -->
<div class="modal fade" id="qrScannerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Scan QR Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="qrScanner"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<script src="https://unpkg.com/html5-qrcode"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Quick Attendance Form
    const quickAttendanceForm = document.getElementById('quickAttendanceForm');
    quickAttendanceForm.addEventListener('submit', function(e) {
        e.preventDefault();
        if (this.checkValidity()) {
            const formData = new FormData(this);
            
            fetch('/gym/php/controllers/admin/attendance_controller.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => console.error('Error:', error));
        }
    });

    // Filter Form
    const filterForm = document.getElementById('filterForm');
    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams(formData);
        window.location.href = '?' + params.toString();
    });

    // Monthly Report Chart
    let chart = null;
    
    function loadMonthlyReport(month, year) {
        fetch(`/gym/php/controllers/admin/attendance_controller.php?action=monthly_report&month=${month}&year=${year}`)
        .then(response => response.json())
        .then(data => {
            const dates = data.map(item => item.date);
            const membersData = data.map(item => parseInt(item.members_count));
            const trainersData = data.map(item => parseInt(item.trainers_count));

            const options = {
                series: [{
                    name: 'Members',
                    data: membersData
                }, {
                    name: 'Trainers',
                    data: trainersData
                }],
                chart: {
                    type: 'line',
                    height: 350
                },
                stroke: {
                    curve: 'smooth'
                },
                xaxis: {
                    categories: dates
                },
                yaxis: {
                    title: {
                        text: 'Attendance Count'
                    }
                }
            };

            if (chart) {
                chart.destroy();
            }
            chart = new ApexCharts(document.querySelector("#monthlyReportChart"), options);
            chart.render();
        });
    }

    // Initialize QR Scanner
    const html5QrcodeScanner = new Html5QrcodeScanner(
        "qrScanner", { fps: 10, qrbox: 250 });
        
    html5QrcodeScanner.render((decodedText, decodedResult) => {
        try {
            const data = JSON.parse(decodedText);
            if (data.user_id && data.type) {
                const formData = new FormData();
                formData.append('user_id', data.user_id);
                formData.append('type', data.type);
                
                fetch('/gym/php/controllers/admin/attendance_controller.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                });
            }
        } catch (e) {
            alert('Invalid QR Code');
        }
    });

    // Load initial monthly report
    const reportMonth = document.getElementById('reportMonth');
    const reportYear = document.getElementById('reportYear');
    
    loadMonthlyReport(reportMonth.value, reportYear.value);
    
    reportMonth.addEventListener('change', () => {
        loadMonthlyReport(reportMonth.value, reportYear.value);
    });
    
    reportYear.addEventListener('change', () => {
        loadMonthlyReport(reportMonth.value, reportYear.value);
    });
});
</script>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>
