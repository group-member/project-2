<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('student');

$opportunity_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get student ID
$stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$student_id = $student['student_id'];

// Get opportunity details
$stmt = $pdo->prepare("
    SELECT o.*, e.company_name, e.company_email, e.company_phone, e.description as company_description
    FROM opportunities o
    JOIN employers e ON o.employer_id = e.employer_id
    WHERE o.opportunity_id = ?
");
$stmt->execute([$opportunity_id]);
$opportunity = $stmt->fetch();

if (!$opportunity) {
    $_SESSION['error'] = "Opportunity not found.";
    header('Location: opportunities.php');
    exit();
}

// Check if applied
$stmt = $pdo->prepare("SELECT * FROM applications WHERE student_id = ? AND opportunity_id = ?");
$stmt->execute([$student_id, $opportunity_id]);
$has_applied = $stmt->fetch();

// Get required skills
$stmt = $pdo->prepare("
    SELECT s.skill_name 
    FROM opportunity_skills os
    JOIN skills s ON os.skill_id = s.skill_id
    WHERE os.opportunity_id = ?
");
$stmt->execute([$opportunity_id]);
$required_skills = $stmt->fetchAll();

$page_title = $opportunity['title'];
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3><?php echo htmlspecialchars($opportunity['title']); ?></h3>
                <h6 class="text-muted">
                    <i class="bi bi-building"></i> <?php echo htmlspecialchars($opportunity['company_name']); ?>
                </h6>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <p><strong><i class="bi bi-tag"></i> Type:</strong> <?php echo ucfirst($opportunity['type']); ?></p>
                        <p><strong><i class="bi bi-geo-alt"></i> Location:</strong> <?php echo $opportunity['location'] ?? 'Remote'; ?></p>
                        <p><strong><i class="bi bi-clock"></i> Duration:</strong> <?php echo $opportunity['duration']; ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong><i class="bi bi-cash"></i> Stipend:</strong> <?php echo $opportunity['stipend'] ?? 'Unpaid'; ?></p>
                        <p><strong><i class="bi bi-calendar"></i> Deadline:</strong> <?php echo date('F d, Y', strtotime($opportunity['deadline'])); ?></p>
                        <p><strong><i class="bi bi-calendar-week"></i> Posted:</strong> <?php echo date('F d, Y', strtotime($opportunity['created_at'])); ?></p>
                    </div>
                </div>
                
                <div class="mb-4">
                    <h5>Description</h5>
                    <p><?php echo nl2br(htmlspecialchars($opportunity['description'])); ?></p>
                </div>
                
                <?php if($opportunity['requirements']): ?>
                <div class="mb-4">
                    <h5>Requirements</h5>
                    <p><?php echo nl2br(htmlspecialchars($opportunity['requirements'])); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if(count($required_skills) > 0): ?>
                <div class="mb-4">
                    <h5>Required Skills</h5>
                    <?php foreach($required_skills as $skill): ?>
                        <span class="badge bg-secondary me-1 p-2"><?php echo htmlspecialchars($skill['skill_name']); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div class="mt-4">
                    <?php if($has_applied): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> You have already applied for this opportunity.
                            <a href="applications.php" class="alert-link">View your application</a>
                        </div>
                    <?php elseif(strtotime($opportunity['deadline']) < time()): ?>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> This opportunity has expired.
                        </div>
                    <?php else: ?>
                        <a href="apply.php?id=<?php echo $opportunity['opportunity_id']; ?>" class="btn btn-primary btn-lg">Apply Now</a>
                    <?php endif; ?>
                    <a href="opportunities.php" class="btn btn-secondary btn-lg">Back to Opportunities</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-building"></i> About the Company</h5>
            </div>
            <div class="card-body">
                <p><strong>Company:</strong> <?php echo htmlspecialchars($opportunity['company_name']); ?></p>
                <?php if($opportunity['company_email']): ?>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($opportunity['company_email']); ?></p>
                <?php endif; ?>
                <?php if($opportunity['company_phone']): ?>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($opportunity['company_phone']); ?></p>
                <?php endif; ?>
                <?php if($opportunity['company_description']): ?>
                    <p><strong>Description:</strong></p>
                    <p><?php echo substr(htmlspecialchars($opportunity['company_description']), 0, 200); ?>...</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Skill Match -->
        <?php if(!$has_applied && count($required_skills) > 0): ?>
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5><i class="bi bi-graph-up"></i> Your Match</h5>
            </div>
            <div class="card-body">
                <?php
                // Get student skills
                $stmt = $pdo->prepare("
                    SELECT s.skill_name 
                    FROM student_skills ss
                    JOIN skills s ON ss.skill_id = s.skill_id
                    WHERE ss.student_id = ?
                ");
                $stmt->execute([$student_id]);
                $student_skills = array_column($stmt->fetchAll(), 'skill_name');
                
                $required_skills_list = array_column($required_skills, 'skill_name');
                $matched = array_intersect($student_skills, $required_skills_list);
                $match_percentage = count($matched) / max(1, count($required_skills_list)) * 100;
                ?>
                <div class="text-center mb-3">
                    <div class="display-4"><?php echo round($match_percentage); ?>%</div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $match_percentage; ?>%"></div>
                    </div>
                    <small class="text-muted">Skills match</small>
                </div>
                <p><strong>Matched Skills:</strong> <?php echo count($matched); ?>/<?php echo count($required_skills_list); ?></p>
                <?php if(count($matched) > 0): ?>
                    <p class="text-success"><small><?php echo implode(', ', $matched); ?></small></p>
                <?php endif; ?>
                <?php $missing = array_diff($required_skills_list, $student_skills); ?>
                <?php if(count($missing) > 0): ?>
                    <p class="text-danger"><strong>Missing Skills:</strong></p>
                    <p><small><?php echo implode(', ', $missing); ?></small></p>
                    <a href="profile.php" class="btn btn-sm btn-warning">Add Missing Skills</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>