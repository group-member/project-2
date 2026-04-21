<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('admin');

// Stats
$students = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'")->fetchColumn();
$employers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='employer' AND status='active'")->fetchColumn();
$pending = $pdo->query("SELECT COUNT(*) FROM users WHERE status='pending'")->fetchColumn();
$opportunities = $pdo->query("SELECT COUNT(*) FROM opportunities WHERE status='open'")->fetchColumn();
$applications = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$placements = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='accepted'")->fetchColumn();

// Monthly data for chart
$monthly = $pdo->query("
    SELECT DATE_FORMAT(applied_date, '%Y-%m') as month, COUNT(*) as count
    FROM applications WHERE applied_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(applied_date, '%Y-%m') ORDER BY month
")->fetchAll();

$page_title = 'Admin Dashboard';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Admin Dashboard</h2>
        <p>SmartMatch System Administration</p>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-2"><div class="card text-white bg-primary"><div class="card-body"><h5>Students</h5><h3><?php echo $students; ?></h3></div></div></div>
    <div class="col-md-2"><div class="card text-white bg-success"><div class="card-body"><h5>Employers</h5><h3><?php echo $employers; ?></h3></div></div></div>
    <div class="col-md-2"><div class="card text-white bg-warning"><div class="card-body"><h5>Pending</h5><h3><?php echo $pending; ?></h3></div></div></div>
    <div class="col-md-2"><div class="card text-white bg-info"><div class="card-body"><h5>Open Jobs</h5><h3><?php echo $opportunities; ?></h3></div></div></div>
    <div class="col-md-2"><div class="card text-white bg-secondary"><div class="card-body"><h5>Applications</h5><h3><?php echo $applications; ?></h3></div></div></div>
    <div class="col-md-2"><div class="card text-white bg-dark"><div class="card-body"><h5>Placements</h5><h3><?php echo $placements; ?></h3></div></div></div>
</div>

<div class="row mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h5>Application Trends (Last 6 Months)</h5></div>
            <div class="card-body">
                <canvas id="trendsChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h5>Quick Actions</h5></div>
            <div class="card-body">
                <a href="manage-users.php?filter=pending" class="btn btn-warning w-100 mb-2">Approve Pending Users (<?php echo $pending; ?>)</a>
                <a href="manage-opportunities.php" class="btn btn-info w-100 mb-2">Manage All Opportunities</a>
                <a href="reports.php" class="btn btn-secondary w-100">View Reports</a>
            </div>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('trendsChart').getContext('2d');
const data = <?php echo json_encode($monthly); ?>;
new Chart(ctx, {
    type: 'line',
    data: { labels: data.map(d=>d.month), datasets: [{label:'Applications', data: data.map(d=>d.count), borderColor:'#007bff', tension:0.1}] }
});
</script>

<?php include '../includes/footer.php'; ?>