<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];
$opportunity_id = $_GET['opportunity_id'] ?? 0;

$stmt = $pdo->prepare("SELECT employer_id FROM employers WHERE user_id=?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

// Verify ownership
if ($opportunity_id) {
    $stmt = $pdo->prepare("SELECT * FROM opportunities WHERE opportunity_id=? AND employer_id=?");
    $stmt->execute([$opportunity_id, $employer_id]);
    $opportunity = $stmt->fetch();
    if (!$opportunity) {
        header('Location: manage-opportunities.php');
        exit();
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $app_id = $_POST['application_id'];
    $new_status = $_POST['new_status'];
    $pdo->prepare("UPDATE applications SET status=? WHERE application_id=?")->execute([$new_status, $app_id]);
    
    // Get student for notification
    $stmt = $pdo->prepare("SELECT student_id FROM applications WHERE application_id=?");
    $stmt->execute([$app_id]);
    $app = $stmt->fetch();
    $stmt = $pdo->prepare("SELECT user_id FROM students WHERE student_id=?");
    $stmt->execute([$app['student_id']]);
    $student = $stmt->fetch();
    addNotification($student['user_id'], "Application Status", "Your application status has been updated to {$new_status}.", SITE_URL . "student/applications.php");
}

// Get applications
if ($opportunity_id) {
    $stmt = $pdo->prepare("
        SELECT a.*, s.full_name, s.reg_no, s.course, s.phone, s.bio, s.cv_path, s.letter_path, u.email
        FROM applications a
        JOIN students s ON a.student_id = s.student_id
        JOIN users u ON s.user_id = u.user_id
        WHERE a.opportunity_id = ?
        ORDER BY a.ml_match_score DESC, a.applied_date DESC
    ");
    $stmt->execute([$opportunity_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, o.title, s.full_name, s.reg_no, s.course, u.email
        FROM applications a
        JOIN opportunities o ON a.opportunity_id = o.opportunity_id
        JOIN students s ON a.student_id = s.student_id
        JOIN users u ON s.user_id = u.user_id
        WHERE o.employer_id = ?
        ORDER BY a.applied_date DESC
    ");
    $stmt->execute([$employer_id]);
}
$applications = $stmt->fetchAll();

$page_title = $opportunity_id ? "Applicants - {$opportunity['title']}" : "All Applicants";
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between">
            <h2><?php echo $opportunity_id ? "Applicants for: {$opportunity['title']}" : "All Applicants"; ?></h2>
            <a href="manage-opportunities.php" class="btn btn-secondary">Back</a>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <?php if(count($applications) > 0): ?>
            <div class="row">
                <?php foreach($applications as $app): ?>
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between">
                                    <h5><?php echo htmlspecialchars($app['full_name']); ?></h5>
                                    <span class="badge bg-<?php echo $app['ml_match_score']>=70?'success':($app['ml_match_score']>=40?'warning':'secondary'); ?>">
                                        AI Match: <?php echo round($app['ml_match_score']); ?>%
                                    </span>
                                </div>
                                <small><?php echo $app['reg_no']; ?> | <?php echo $app['course']; ?></small>
                            </div>
                            <div class="card-body">
                                <p><strong>Applied:</strong> <?php echo date('M d, Y', strtotime($app['applied_date'])); ?></p>
                                <p><strong>Email:</strong> <?php echo $app['email']; ?></p>
                                <p><strong>Phone:</strong> <?php echo $app['phone'] ?? 'Not provided'; ?></p>
                                <?php if($app['cover_letter']): ?>
                                    <p><strong>Cover Letter:</strong><br><?php echo nl2br(htmlspecialchars(substr($app['cover_letter'], 0, 200))); ?>...</p>
                                <?php endif; ?>
                                <div class="mt-2">
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="application_id" value="<?php echo $app['application_id']; ?>">
                                        <select name="new_status" class="form-select form-select-sm" style="width:130px;">
                                            <option value="pending" <?php echo $app['status']=='pending'?'selected':''; ?>>Pending</option>
                                            <option value="viewed" <?php echo $app['status']=='viewed'?'selected':''; ?>>Viewed</option>
                                            <option value="shortlisted" <?php echo $app['status']=='shortlisted'?'selected':''; ?>>Shortlist</option>
                                            <option value="accepted" <?php echo $app['status']=='accepted'?'selected':''; ?>>Accept</option>
                                            <option value="rejected" <?php echo $app['status']=='rejected'?'selected':''; ?>>Reject</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-sm btn-primary">Update</button>
                                    </form>
                                </div>
                                <div class="mt-2">
                                    <?php if($app['cv_path']): ?>
                                        <a href="<?php echo SITE_URL; ?>uploads/students/<?php echo $app['cv_path']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">View CV</a>
                                    <?php endif; ?>
                                    <?php if($app['letter_path']): ?>
                                        <a href="<?php echo SITE_URL; ?>uploads/students/<?php echo $app['letter_path']; ?>" class="btn btn-sm btn-outline-secondary" target="_blank">View Letter</a>
                                    <?php endif; ?>
                                    <a href="mailto:<?php echo $app['email']; ?>" class="btn btn-sm btn-outline-success">Email</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">No applications yet.</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>