<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('student');

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id=?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$student_id = $student['student_id'];

$stmt = $pdo->prepare("
    SELECT a.*, o.title, o.type, e.company_name, o.opportunity_id
    FROM applications a
    JOIN opportunities o ON a.opportunity_id = o.opportunity_id
    JOIN employers e ON o.employer_id = e.employer_id
    WHERE a.student_id = ?
    ORDER BY a.applied_date DESC
");
$stmt->execute([$student_id]);
$applications = $stmt->fetchAll();

$page_title = 'My Applications';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>My Applications</h2>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <?php if(count($applications) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Opportunity</th><th>Company</th><th>Type</th><th>Applied Date</th><th> match score</th><th> Status</th><th>Action</th><th>AI Feedback</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($applications as $app): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($app['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($app['company_name']); ?></td>
                                <td><span class="badge bg-<?php echo $app['type']=='internship'?'info':'warning'; ?>"><?php echo ucfirst($app['type']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($app['applied_date'])); ?></td>
                                <td><span class="badge bg-<?php echo $app['ml_match_score']>=70?'success':($app['ml_match_score']>=40?'warning':'secondary'); ?>"><?php echo round($app['ml_match_score']); ?>%</span></td>
                                <td>
                                    <?php
                                    $colors = ['pending'=>'secondary', 'viewed'=>'info', 'shortlisted'=>'primary', 'accepted'=>'success', 'rejected'=>'danger'];
                                    echo '<span class="badge bg-'.$colors[$app['status']].'">'.ucfirst($app['status']).'</span>';
                                    ?>
                                </td>
                                <td><a href="opportunities.php?id=<?php echo $app['opportunity_id']; ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                            <td>
    <a href="match-feedback.php?app_id=<?php echo $app['application_id']; ?>" class="btn btn-sm btn-info">
        <i class="bi bi-robot"></i> Get AI Feedback
    </a>
</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">
                <h5>No applications yet</h5>
                <a href="opportunities.php" class="btn btn-primary">Browse Opportunities</a>
            </div>
        <?php endif; ?>
    </div>
    
</div>

<?php include '../includes/footer.php'; ?>