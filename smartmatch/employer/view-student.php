<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/matching-algorithm.php';
require_once '../api/skill-gap.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];
$student_id = $_GET['id'] ?? 0;
$opportunity_id = $_GET['opportunity_id'] ?? 0;

// Get employer ID
$stmt = $pdo->prepare("SELECT employer_id FROM employers WHERE user_id = ?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

// Get student details
$stmt = $pdo->prepare("
    SELECT s.*, u.email 
    FROM students s
    JOIN users u ON s.user_id = u.user_id
    WHERE s.student_id = ? AND u.status = 'active'
");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    $_SESSION['error'] = "Student not found.";
    header('Location: matched-students.php');
    exit();
}

// Get student skills
$stmt = $pdo->prepare("
    SELECT s.skill_name, ss.proficiency_level
    FROM student_skills ss
    JOIN skills s ON ss.skill_id = s.skill_id
    WHERE ss.student_id = ?
    ORDER BY ss.proficiency_level DESC
");
$stmt->execute([$student_id]);
$student_skills = $stmt->fetchAll();

// Calculate match score if opportunity specified
$match_score = 0;
$skill_gap = null;
if ($opportunity_id) {
    $match_score = calculateMatchScore($student_id, $opportunity_id);
    $skill_gap = analyzeSkillGap($student_id, $opportunity_id);
    
    // Get opportunity details
    $stmt = $pdo->prepare("SELECT title FROM opportunities WHERE opportunity_id = ? AND employer_id = ?");
    $stmt->execute([$opportunity_id, $employer_id]);
    $opportunity = $stmt->fetch();
}

$page_title = 'Student Profile - ' . $student['full_name'];
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center">
            <h2>Student Profile</h2>
            <?php if($opportunity_id): ?>
                <a href="matched-students.php?opportunity_id=<?php echo $opportunity_id; ?>" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Matched Students
                </a>
            <?php else: ?>
                <a href="matched-students.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-person-badge"></i> Personal Information</h5>
            </div>
            <div class="card-body">
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($student['full_name']); ?></p>
                <p><strong>Registration No:</strong> <?php echo $student['reg_no']; ?></p>
                <p><strong>Course:</strong> <?php echo $student['course']; ?></p>
                <p><strong>Year of Study:</strong> <?php echo $student['year_of_study']; ?>th Year</p>
                <p><strong>Phone:</strong> <?php echo $student['phone'] ?? 'Not provided'; ?></p>
                <p><strong>Email:</strong> <?php echo $student['email']; ?></p>
            </div>
        </div>
        
        <?php if($student['cv_path'] || $student['intro_letter_path']): ?>
        <div class="card mt-3">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-file-earmark-text"></i> Documents</h5>
            </div>
            <div class="card-body">
                <?php if($student['cv_path']): ?>
                    <a href="<?php echo SITE_URL; ?>uploads/students/<?php echo $student['cv_path']; ?>" class="btn btn-sm btn-outline-primary mb-2 w-100" target="_blank">
                        <i class="bi bi-file-pdf"></i> Download CV
                    </a>
                <?php endif; ?>
                <?php if($student['intro_letter_path']): ?>
                    <a href="<?php echo SITE_URL; ?>uploads/students/<?php echo $student['intro_letter_path']; ?>" class="btn btn-sm btn-outline-secondary w-100" target="_blank">
                        <i class="bi bi-file-text"></i> Download Introductory Letter
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-8">
        <?php if($opportunity_id): ?>
            <div class="card mb-3">
                <div class="card-header bg-success text-white">
                    <h5><i class="bi bi-graph-up"></i> Match Analysis for: <?php echo htmlspecialchars($opportunity['title']); ?></h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="display-4"><?php echo $match_score; ?>%</div>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar bg-success" style="width: <?php echo $match_score; ?>%"></div>
                        </div>
                        <p class="mt-2">Overall Match Score</p>
                    </div>
                    
                    <?php if($skill_gap): ?>
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <h6>Student's Skills:</h6>
                                <?php if(count($skill_gap['student_skills']) > 0): ?>
                                    <?php foreach($skill_gap['student_skills'] as $skill): ?>
                                        <span class="badge bg-primary me-1 mb-1"><?php echo $skill; ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted">No skills added</p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <h6>Required Skills:</h6>
                                <?php foreach($skill_gap['required_skills'] as $skill): ?>
                                    <span class="badge bg-secondary me-1 mb-1"><?php echo $skill; ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <?php if(count($skill_gap['matched_skills']) > 0): ?>
                            <div class="mt-3">
                                <h6 class="text-success">Matched Skills:</h6>
                                <?php foreach($skill_gap['matched_skills'] as $skill): ?>
                                    <span class="badge bg-success me-1"><?php echo $skill; ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if(count($skill_gap['missing_skills']) > 0): ?>
                            <div class="mt-3">
                                <h6 class="text-warning">Missing Skills:</h6>
                                <?php foreach($skill_gap['missing_skills'] as $skill): ?>
                                    <span class="badge bg-warning text-dark me-1"><?php echo $skill; ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-tags"></i> Skills & Competencies</h5>
            </div>
            <div class="card-body">
                <?php if(count($student_skills) > 0): ?>
                    <div class="row">
                        <?php foreach($student_skills as $skill): ?>
                            <div class="col-md-6 mb-2">
                                <div class="skill-item">
                                    <strong><?php echo htmlspecialchars($skill['skill_name']); ?></strong>
                                    <div class="progress mt-1" style="height: 8px;">
                                        <div class="progress-bar bg-<?php 
                                            echo $skill['proficiency_level'] >= 4 ? 'success' : 
                                                 ($skill['proficiency_level'] >= 3 ? 'info' : 
                                                 ($skill['proficiency_level'] >= 2 ? 'warning' : 'danger')); 
                                        ?>" style="width: <?php echo $skill['proficiency_level'] * 20; ?>%"></div>
                                    </div>
                                    <small class="text-muted">
                                        Level <?php echo $skill['proficiency_level']; ?>/5 - 
                                        <?php 
                                            $levels = ['Beginner', 'Basic', 'Intermediate', 'Advanced', 'Expert'];
                                            echo $levels[$skill['proficiency_level'] - 1];
                                        ?>
                                    </small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No skills added yet.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if($student['bio']): ?>
        <div class="card mt-3">
            <div class="card-header">
                <h5><i class="bi bi-chat-text"></i> About the Student</h5>
            </div>
            <div class="card-body">
                <p><?php echo nl2br(htmlspecialchars($student['bio'])); ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if($opportunity_id): ?>
        <div class="card mt-3">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-envelope"></i> Take Action</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <a href="mailto:<?php echo $student['email']; ?>" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-envelope"></i> Contact Student
                        </a>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-success w-100 mb-2" onclick="inviteToApply(<?php echo $student_id; ?>, <?php echo $opportunity_id; ?>)">
                            <i class="bi bi-envelope-paper"></i> Invite to Apply
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function inviteToApply(studentId, opportunityId) {
    if(confirm('Send invitation to this student to apply for this position?')) {
        $.ajax({
            url: '../api/invite-student.php',
            type: 'POST',
            data: {
                student_id: studentId,
                opportunity_id: opportunityId
            },
            success: function(response) {
                if(response.success) {
                    alert('Invitation sent successfully!');
                } else {
                    alert('Failed to send invitation. ' + response.message);
                }
            }
        });
    }
}
</script>

<?php include '../includes/footer.php'; ?>