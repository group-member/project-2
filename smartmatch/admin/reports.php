<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('admin');

// Get statistics
$total_students = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student' AND status='active'")->fetchColumn();
$total_employers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='employer' AND status='active'")->fetchColumn();
$total_applications = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$placements = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='accepted'")->fetchColumn();

// Top skills
$top_skills = $pdo->query("
    SELECT s.skill_name, COUNT(os.opportunity_id) as demand
    FROM opportunity_skills os JOIN skills s ON os.skill_id=s.skill_id
    GROUP BY s.skill_id ORDER BY demand DESC LIMIT 10
")->fetchAll();

// Top companies
$top_companies = $pdo->query("
    SELECT e.company_name, COUNT(o.opportunity_id) as jobs, COUNT(a.application_id) as apps
    FROM employers e
    LEFT JOIN opportunities o ON e.employer_id=o.employer_id
    LEFT JOIN applications a ON o.opportunity_id=a.opportunity_id
    GROUP BY e.employer_id ORDER BY apps DESC LIMIT 10
")->fetchAll();

$page_title = 'Reports';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>System Reports</h2>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-3"><div class="card bg-primary text-white"><div class="card-body"><h5>Total Students</h5><h3><?php echo $total_students; ?></h3></div></div></div>
    <div class="col-md-3"><div class="card bg-success text-white"><div class="card-body"><h5>Total Employers</h5><h3><?php echo $total_employers; ?></h3></div></div></div>
    <div class="col-md-3"><div class="card bg-info text-white"><div class="card-body"><h5>Applications</h5><h3><?php echo $total_applications; ?></h3></div></div></div>
    <div class="col-md-3"><div class="card bg-dark text-white"><div class="card-body"><h5>Placement Rate</h5><h3><?php echo $total_applications>0 ? round($placements/$total_applications*100) : 0; ?>%</h3></div></div></div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h5>Top In-Demand Skills</h5></div>
            <div class="card-body">
                <?php foreach($top_skills as $s): ?>
                    <div class="mb-2"><div class="d-flex justify-content-between"><span><?php echo $s['skill_name']; ?></span><span><?php echo $s['demand']; ?> jobs</span></div><div class="progress"><div class="progress-bar" style="width: <?php echo min(100, $s['demand']/2); ?>%"></div></div></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h5>Top Employers by Applications</h5></div>
            <div class="card-body">
                <table class="table table-sm"><thead><tr><th>Company</th><th>Jobs</th><th>Applications</th></tr></thead><tbody>
                <?php foreach($top_companies as $c): ?>
                    <tr><td><?php echo $c['company_name']; ?></td><td><?php echo $c['jobs'] ?? 0; ?></td><td><?php echo $c['apps'] ?? 0; ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>