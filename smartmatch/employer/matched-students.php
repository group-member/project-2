<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/matching-algorithm.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];

// Get employer ID
$stmt = $pdo->prepare("SELECT employer_id FROM employers WHERE user_id = ?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

$opportunity_id = $_GET['opportunity_id'] ?? 0;
$search = $_GET['search'] ?? '';

// Get opportunity if specified
if ($opportunity_id > 0) {
    $stmt = $pdo->prepare("
        SELECT * FROM opportunities 
        WHERE opportunity_id = ? AND employer_id = ?
    ");
    $stmt->execute([$opportunity_id, $employer_id]);
    $opportunity = $stmt->fetch();
    
    if (!$opportunity) {
        $_SESSION['error'] = "Opportunity not found.";
        header('Location: manage-opportunities.php');
        exit();
    }
    
    // Get matched students based on opportunity requirements
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.*, u.email,
               (SELECT COUNT(*) FROM student_skills ss 
                WHERE ss.student_id = s.student_id) as skill_count,
               (SELECT COUNT(*) FROM opportunity_skills os 
                WHERE os.opportunity_id = ? AND os.skill_id IN 
                (SELECT skill_id FROM student_skills WHERE student_id = s.student_id)) as matching_skills
        FROM students s
        JOIN users u ON s.user_id = u.user_id
        WHERE u.status = 'active'
        AND s.profile_complete = 1
        HAVING matching_skills > 0
        ORDER BY matching_skills DESC, skill_count DESC
    ");
    $stmt->execute([$opportunity_id]);
    $matched_students = $stmt->fetchAll();
    
    // Calculate match percentage for each student
    foreach ($matched_students as &$student) {
        $student['match_percentage'] = calculateMatchScore($student['student_id'], $opportunity_id);
    }
} else {
    // Get all opportunities
    $stmt = $pdo->prepare("
        SELECT * FROM opportunities 
        WHERE employer_id = ? AND status = 'open'
        ORDER BY created_at DESC
    ");
    $stmt->execute([$employer_id]);
    $opportunities = $stmt->fetchAll();
    
    $matched_students = [];
}

$page_title = $opportunity_id > 0 ? 'Matched Students - ' . $opportunity['title'] : 'Matched Students';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h2>
                    <?php if($opportunity_id > 0): ?>
                        Matched Students for: <?php echo htmlspecialchars($opportunity['title']); ?>
                    <?php else: ?>
                        Potential Candidates
                    <?php endif; ?>
                </h2>
                <?php if($opportunity_id > 0): ?>
                    <p class="text-muted">
                        Students whose skills match this opportunity
                    </p>
                <?php else: ?>
                    <p class="text-muted">
                        Select an opportunity to see matched students
                    </p>
                <?php endif; ?>
            </div>
            <div>
                <?php if($opportunity_id > 0): ?>
                    <a href="manage-opportunities.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Opportunities
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if($opportunity_id == 0): ?>
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5><i class="bi bi-briefcase"></i> Your Opportunities</h5>
                </div>
                <div class="card-body">
                    <?php if(count($opportunities) > 0): ?>
                        <div class="row">
                            <?php foreach($opportunities as $opp): ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body">
                                            <h5><?php echo htmlspecialchars($opp['title']); ?></h5>
                                            <p class="text-muted">
                                                <i class="bi bi-geo-alt"></i> <?php echo $opp['location'] ?? 'Remote'; ?> | 
                                                <i class="bi bi-clock"></i> <?php echo $opp['duration']; ?>
                                            </p>
                                            <p><?php echo substr($opp['description'], 0, 100); ?>...</p>
                                            <div class="d-flex justify-content-between">
                                                <span class="badge bg-<?php echo $opp['status'] == 'open' ? 'success' : 'secondary'; ?>">
                                                    <?php echo ucfirst($opp['status']); ?>
                                                </span>
                                                <a href="matched-students.php?opportunity_id=<?php echo $opp['opportunity_id']; ?>" class="btn btn-sm btn-primary">
                                                    View Matched Students
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center">
                            <i class="bi bi-briefcase fs-1"></i>
                            <h5>No Opportunities Posted</h5>
                            <p>Post your first opportunity to see matched students.</p>
                            <a href="post-opportunity.php" class="btn btn-primary">Post Opportunity</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row mt-3">
        <div class="col-md-12">
            <?php if(count($matched_students) > 0): ?>
                <div class="row">
                    <?php foreach($matched_students as $student): ?>
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5><?php echo htmlspecialchars($student['full_name']); ?></h5>
                                        <span class="badge bg-success">Match: <?php echo $student['match_percentage']; ?>%</span>
                                    </div>
                                    <p class="text-muted mb-0"><?php echo $student['reg_no']; ?> | <?php echo $student['course']; ?></p>
                                </div>
                                <div class="card-body">
                                    <p><strong>Skills Match:</strong> <?php echo $student['matching_skills']; ?> matching skills</p>
                                    
                                    <?php if($student['bio']): ?>
                                        <p><strong>About:</strong><br><?php echo htmlspecialchars(substr($student['bio'], 0, 150)); ?>...</p>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3">
                                        <a href="view-student.php?id=<?php echo $student['student_id']; ?>&opportunity_id=<?php echo $opportunity_id; ?>" class="btn btn-sm btn-primary">
                                            View Full Profile
                                        </a>
                                        <a href="mailto:<?php echo $student['email']; ?>" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-envelope"></i> Contact
                                        </a>
                                        <?php
                                        // Check if already applied
                                        $stmt = $pdo->prepare("SELECT application_id FROM applications WHERE student_id = ? AND opportunity_id = ?");
                                        $stmt->execute([$student['student_id'], $opportunity_id]);
                                        $has_applied = $stmt->fetch();
                                        ?>
                                        <?php if(!$has_applied): ?>
                                            <button class="btn btn-sm btn-warning" onclick="inviteToApply(<?php echo $student['student_id']; ?>, <?php echo $opportunity_id; ?>)">
                                                <i class="bi bi-envelope-paper"></i> Invite to Apply
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="bi bi-people fs-1"></i>
                    <h5>No Matching Students Found</h5>
                    <p>No students have skills that match this opportunity yet.</p>
                    <div class="mt-3">
                        <a href="edit-opportunity.php?id=<?php echo $opportunity_id; ?>" class="btn btn-warning">
                            <i class="bi bi-pencil"></i> Update Requirements
                        </a>
                        <a href="post-opportunity.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Post New Opportunity
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<script>
function inviteToApply(studentId, opportunityId) {
    if(confirm('Send invitation to this student to apply?')) {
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