<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/ml_match.php';

requireRole('student');

$user_id = $_SESSION['user_id'];
$opportunity_id = $_GET['id'] ?? 0;

if (!$opportunity_id) {
    header('Location: opportunities.php');
    exit();
}

// Get student
$stmt = $pdo->prepare("SELECT * FROM students WHERE user_id=?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student['profile_complete']) {
    $_SESSION['error'] = "Complete your profile first!";
    header('Location: profile.php');
    exit();
}

$student_id = $student['student_id'];

// Check already applied
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=? AND opportunity_id=?");
$stmt->execute([$student_id, $opportunity_id]);
if ($stmt->fetchColumn() > 0) {
    $_SESSION['error'] = "Already applied!";
    header('Location: applications.php');
    exit();
}

// Get opportunity
$stmt = $pdo->prepare("SELECT o.*, e.company_name, e.employer_id FROM opportunities o JOIN employers e ON o.employer_id=e.employer_id WHERE o.opportunity_id=?");
$stmt->execute([$opportunity_id]);
$opportunity = $stmt->fetch();

if (!$opportunity) {
    header('Location: opportunities.php');
    exit();
}

$ml = new MLMatcher();
$match_score = $ml->predictMatch($student_id, $opportunity_id);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cover = trim($_POST['cover_letter'] ?? '');
    
    $stmt = $pdo->prepare("INSERT INTO applications (student_id, opportunity_id, cover_letter, ml_match_score, status) VALUES (?, ?, ?, ?, 'pending')");
    if ($stmt->execute([$student_id, $opportunity_id, $cover, $match_score])) {
        // Notify employer
        addNotification($opportunity['employer_id'], 'New Application', "{$student['full_name']} applied for {$opportunity['title']}. Match: {$match_score}%", SITE_URL . "employer/applicants.php?opportunity_id={$opportunity_id}");
        $success = "Application submitted!";
        header("refresh:2;url=applications.php");
    } else {
        $error = "Submission failed.";
    }
}

$page_title = 'Apply - ' . $opportunity['title'];
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(!$success): ?>
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5>Apply for: <?php echo htmlspecialchars($opportunity['title']); ?></h5>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <p><strong><?php echo $opportunity['company_name']; ?></strong> | <?php echo ucfirst($opportunity['type']); ?> | <?php echo $opportunity['duration']; ?></p>
                    <p><strong>AI Match Score:</strong> <span class="badge bg-<?php echo $match_score>=70?'success':($match_score>=40?'warning':'secondary'); ?>"><?php echo round($match_score); ?>%</span></p>
                </div>
                
                <form method="POST">
                    <div class="mb-3">
                        <label>Cover Letter / Notes</label>
                        <textarea name="cover_letter" class="form-control" rows="5" placeholder="Why are you a good fit?"></textarea>
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="opportunities.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Submit Application</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>