<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/ml_match.php';

requireRole('student');

$user_id = $_SESSION['user_id'];
$application_id = $_GET['app_id'] ?? 0;

// Get student
$stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id=?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$student_id = $student['student_id'];

// Get application details
$stmt = $pdo->prepare("
    SELECT a.*, o.title, o.description, o.type, e.company_name,
           o.opportunity_id
    FROM applications a
    JOIN opportunities o ON a.opportunity_id = o.opportunity_id
    JOIN employers e ON o.employer_id = e.employer_id
    WHERE a.application_id = ? AND a.student_id = ?
");
$stmt->execute([$application_id, $student_id]);
$application = $stmt->fetch();

if (!$application) {
    header('Location: applications.php');
    exit();
}

$ml = new MLMatcher();
$feedback = $ml->getMatchFeedback($student_id, $application['opportunity_id']);

$page_title = 'Match Feedback - ' . $application['title'];
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="applications.php">My Applications</a></li>
                <li class="breadcrumb-item active">Match Feedback</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <!-- Match Score Card -->
        <div class="card mb-4 shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-1">
            <i class="bi bi-graph-up"></i> AI Match Analysis
        </h5>
        <small>
            For: <?php echo htmlspecialchars($application['title']); ?> 
            at <?php echo htmlspecialchars($application['company_name']); ?>
        </small>
    </div>

    <div class="card-body">
        <div class="row text-center align-items-center g-3">

            <!-- MATCH SCORE -->
            <div class="col-lg-4 col-md-6 col-12">
                <div class="p-3 border rounded h-100">
                    <div class="h1 fw-bold text-<?php 
                        echo $feedback['match_percentage'] >= 70 ? 'success' : 
                            ($feedback['match_percentage'] >= 40 ? 'warning' : 'danger'); ?>">
                        <?php echo round($feedback['match_percentage']); ?>%
                    </div>
                    <p class="mb-0">Overall Match Score</p>
                </div>
            </div>

            <!-- SUCCESS PROBABILITY -->
            <div class="col-lg-4 col-md-6 col-12">
                <div class="p-3 border rounded h-100 d-flex flex-column justify-content-center">
                    <span class="badge fs-6 bg-<?php 
                        echo $feedback['success_probability'] == 'High' ? 'success' : 
                            ($feedback['success_probability'] == 'Medium' ? 'warning' : 'danger'); ?>">
                        <?php echo $feedback['success_probability'] ?? 'Unknown'; ?> Chance
                    </span>
                    <p class="mt-2 mb-0 small">
                        <?php echo $feedback['success_message'] ?? ''; ?>
                    </p>
                </div>
            </div>

            <!-- PROGRESS BAR -->
            <div class="col-lg-4 col-md-12 col-12">
                <div class="p-3 border rounded h-100">
                    <div class="progress mb-2" style="height: 25px;">
                        <div class="progress-bar bg-<?php 
                            echo $feedback['match_percentage'] >= 70 ? 'success' : 
                                ($feedback['match_percentage'] >= 40 ? 'warning' : 'danger'); ?>" 
                             style="width: <?php echo $feedback['match_percentage']; ?>%">
                            <?php echo round($feedback['match_percentage']); ?>%
                        </div>
                    </div>
                    <p class="mb-0 small">
                        Based on AI analysis of your profile vs job requirements
                    </p>
                </div>
            </div>

        </div>
    </div>
</div>        
        <!-- Strengths Card -->
        <?php if(!empty($feedback['strengths'])): ?>
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white">
                <h5><i class="bi bi-check-circle"></i> Your Strengths</h5>
            </div>
            <div class="card-body">
                <ul>
                    <?php foreach($feedback['strengths'] as $strength): ?>
                        <li><?php echo $strength; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Weaknesses Card -->
        <?php if(!empty($feedback['weaknesses'])): ?>
        <div class="card mb-4 border-danger">
            <div class="card-header bg-danger text-white">
                <h5><i class="bi bi-exclamation-triangle"></i> Areas for Improvement</h5>
            </div>
            <div class="card-body">
                <ul>
                    <?php foreach($feedback['weaknesses'] as $weakness): ?>
                        <li><?php echo $weakness; ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Skill Gap Analysis -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-tags"></i> Detailed Skill Analysis</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6>Your Matched Skills (<?php echo $feedback['skill_analysis']['total_matched']; ?>)</h6>
                        <?php if(!empty($feedback['skill_analysis']['matched'])): ?>
                            <div class="d-flex flex-wrap">
                                <?php foreach($feedback['skill_analysis']['matched'] as $skill): ?>
                                    <span class="badge bg-success m-1 p-2"><?php echo $skill; ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No matching skills found</p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <h6>Missing Skills (<?php echo $feedback['skill_analysis']['total_missing']; ?>)</h6>
                        <?php if(!empty($feedback['skill_analysis']['missing'])): ?>
                            <div class="d-flex flex-wrap">
                                <?php foreach($feedback['skill_analysis']['missing'] as $skill): ?>
                                    <span class="badge bg-danger m-1 p-2"><?php echo $skill; ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-success">You have all required skills!</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-success" style="width: <?php echo ($feedback['skill_analysis']['total_matched'] / max(1, $feedback['skill_analysis']['total_required'])) * 100; ?>%">
                            Skills Match
                        </div>
                        <div class="progress-bar bg-danger" style="width: <?php echo ($feedback['skill_analysis']['total_missing'] / max(1, $feedback['skill_analysis']['total_required'])) * 100; ?>%">
                            Skills Gap
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recommendations -->
        <div class="card mb-4">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-lightbulb"></i> AI Recommendations</h5>
            </div>
            <div class="card-body">
                <?php foreach($feedback['recommendations'] as $rec): ?>
                    <div class="alert alert-<?php echo $rec['type'] == 'apply' ? 'success' : 'info'; ?>">
                        <strong><?php echo ucfirst($rec['type']); ?>:</strong> <?php echo $rec['message']; ?>
                        <br>
                        <small><i class="bi bi-arrow-right"></i> <?php echo $rec['action']; ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Quick Stats -->
        <div class="card mb-4">
            <div class="card-header bg-secondary text-white">
                <h5><i class="bi bi-person"></i> Your Profile Snapshot</h5>
            </div>
            <div class="card-body">
                <p><strong>Course:</strong> <?php echo $feedback['student']['course'] ?? 'Not set'; ?></p>
                <p><strong>Skills Added:</strong> <?php echo $feedback['student']['skills_count'] ?? 0; ?></p>
                <a href="profile.php" class="btn btn-sm btn-outline-primary w-100">Update Profile</a>
            </div>
        </div>
        
        <!-- Opportunity Details -->
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-briefcase"></i> Opportunity Details</h5>
            </div>
            <div class="card-body">
                <p><strong>Position:</strong> <?php echo htmlspecialchars($feedback['opportunity']['title'] ?? ''); ?></p>
                <p><strong>Company:</strong> <?php echo htmlspecialchars($feedback['opportunity']['company'] ?? ''); ?></p>
                <p><strong>Required Skills:</strong> <?php echo $feedback['skill_analysis']['total_required']; ?></p>
                <a href="opportunities.php?id=<?php echo $application['opportunity_id']; ?>" class="btn btn-sm btn-outline-info w-100">View Opportunity</a>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-gear"></i> What to Do Next?</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="profile.php#skills" class="btn btn-success">
                        <i class="bi bi-plus-circle"></i> Add Missing Skills
                    </a>
                    <a href="opportunities.php" class="btn btn-primary">
                        <i class="bi bi-search"></i> Find Better Matches
                    </a>
                    <a href="skill-gap.php" class="btn btn-info">
                        <i class="bi bi-graph-up"></i> View Full Skill Analysis
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>