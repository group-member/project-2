<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/ml_match.php';

requireRole('student');

$user_id = $_SESSION['user_id'];
$ml = new MLMatcher();

$stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id=?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$student_id = $student['student_id'];

// Get student skills
$stmt = $pdo->prepare("SELECT s.skill_name, ss.proficiency FROM student_skills ss JOIN skills s ON ss.skill_id=s.skill_id WHERE ss.student_id=?");
$stmt->execute([$student_id]);
$my_skills = $stmt->fetchAll();
$my_skill_names = array_column($my_skills, 'skill_name');

// Get in-demand skills
$stmt = $pdo->query("
    SELECT s.skill_name, COUNT(os.opportunity_id) as demand
    FROM opportunity_skills os
    JOIN skills s ON os.skill_id = s.skill_id
    GROUP BY s.skill_id
    ORDER BY demand DESC
    LIMIT 15
");
$in_demand = $stmt->fetchAll();

// Get ML recommendations
$ml_recs = $ml->recommendSkills($student_id);

$page_title = 'Skill Gap Analysis';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Skill Gap Analysis</h2>
        <p>AI-powered insights to improve your employability</p>
    </div>
</div>

<div class="row mt-4">
    <!-- Your Skills -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5><i class="bi bi-check-circle"></i> Your Skills</h5>
            </div>
            <div class="card-body">
                <?php if(count($my_skills) > 0): ?>
                    <?php foreach($my_skills as $skill): ?>
                        <div class="mb-2">
                            <strong><?php echo $skill['skill_name']; ?></strong>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-success" style="width: <?php echo $skill['proficiency']*20; ?>%"></div>
                            </div>
                            <small>Level <?php echo $skill['proficiency']; ?>/5</small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No skills added. Add skills to get matches!</p>
                <?php endif; ?>
                <a href="profile.php" class="btn btn-sm btn-outline-success mt-2">Manage Skills</a>
            </div>
        </div>
    </div>
    
    <!-- AI Recommendations -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-robot"></i> AI Recommendations</h5>
            </div>
            <div class="card-body">
                <?php if(count($ml_recs) > 0): ?>
                    <p>Based on successful placements, learn these skills:</p>
                    <?php foreach($ml_recs as $rec): ?>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between">
                                <strong><?php echo $rec['skill']; ?></strong>
                                <span class="text-muted"><?php echo round($rec['importance']*100); ?>% relevance</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" style="width: <?php echo $rec['importance']*100; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">Add skills to get AI recommendations.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- In-Demand Skills -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-bar-chart"></i> Most In-Demand Skills in the Market</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach($in_demand as $skill): ?>
                        <div class="col-md-4 mb-2">
                            <div class="d-flex justify-content-between">
                                <span><?php echo $skill['skill_name']; ?></span>
                                <span class="badge bg-primary"><?php echo $skill['demand']; ?> jobs</span>
                            </div>
                            <?php $has = in_array($skill['skill_name'], $my_skill_names); ?>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar bg-<?php echo $has ? 'success' : 'secondary'; ?>" style="width: <?php echo min(100, $skill['demand']/2); ?>%"></div>
                            </div>
                            <?php if(!$has): ?>
                                <small class="text-danger">Missing skill - Add to your profile</small>
                            <?php else: ?>
                                <small class="text-success">✓ You have this skill</small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>