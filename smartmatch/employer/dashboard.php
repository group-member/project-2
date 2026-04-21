<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM employers WHERE user_id=?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

// Stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM opportunities WHERE employer_id=?");
$stmt->execute([$employer_id]);
$total_opps = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM opportunities WHERE employer_id=? AND status='open'");
$stmt->execute([$employer_id]);
$open_opps = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM applications a 
    JOIN opportunities o ON a.opportunity_id=o.opportunity_id 
    WHERE o.employer_id=?
");
$stmt->execute([$employer_id]);
$total_apps = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT a.*, o.title, s.full_name, s.reg_no 
    FROM applications a
    JOIN opportunities o ON a.opportunity_id=o.opportunity_id
    JOIN students s ON a.student_id=s.student_id
    WHERE o.employer_id=?
    ORDER BY a.applied_date DESC
    LIMIT 5
");
$stmt->execute([$employer_id]);
$recent_apps = $stmt->fetchAll();

$page_title = 'Dashboard';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Welcome, <?php echo htmlspecialchars($employer['company_name']); ?>!</h2>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-3"><div class="card text-white bg-primary"><div class="card-body"><h5>Total Opportunities</h5><h3><?php echo $total_opps; ?></h3></div></div></div>
    <div class="col-md-3"><div class="card text-white bg-success"><div class="card-body"><h5>Open Positions</h5><h3><?php echo $open_opps; ?></h3></div></div></div>
<div class="col-md-3">
    <a href="applicants.php" class="text-decoration-none">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5>Applications</h5>
                <h3><?php echo $total_apps; ?></h3>
                <small>View all applicants</small>
            </div>
        </div>
    </a>
</div>
    <div class="col-md-3"><div class="card text-white bg-warning"><div class="card-body"><h5>Quick Actions</h5><a href="post-opportunity.php" class="btn btn-light btn-sm">Post Job</a></div></div></div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header"><h5>Recent Applications</h5></div>
            <div class="card-body">
                <?php if(count($recent_apps) > 0): ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Student</th><th>Opportunity</th><th>Applied</th><th>AI Match</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach($recent_apps as $app): ?>
                                    <tr>
                                        <td><?php echo $app['full_name']; ?><br><small><?php echo $app['reg_no']; ?></small></td>
                                        <td><?php echo $app['title']; ?></td>
                                        <td><?php echo date('M d', strtotime($app['applied_date'])); ?></td>
                                        <td><span class="badge bg-<?php echo $app['ml_match_score']>=70?'success':($app['ml_match_score']>=40?'warning':'secondary'); ?>"><?php echo round($app['ml_match_score']); ?>%</span></td>
                                        <td><span class="badge bg-secondary"><?php echo $app['status']; ?></span></td>
                                        <td><a href="applicants.php?opportunity_id=<?php echo $app['opportunity_id']; ?>" class="btn btn-sm btn-primary">View</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No applications yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>