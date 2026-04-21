<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT employer_id FROM employers WHERE user_id=?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $type = $_POST['type'];
    $location = trim($_POST['location']);
    $duration = trim($_POST['duration']);
    $stipend = trim($_POST['stipend']);
    $requirements = trim($_POST['requirements']);
    $deadline = $_POST['deadline'];
    
    $stmt = $pdo->prepare("INSERT INTO opportunities (employer_id, title, description, type, location, duration, stipend, requirements, deadline) VALUES (?,?,?,?,?,?,?,?,?)");
    if ($stmt->execute([$employer_id, $title, $desc, $type, $location, $duration, $stipend, $requirements, $deadline])) {
        $opp_id = $pdo->lastInsertId();
        
        // Add skills
        if (isset($_POST['skills'])) {
            foreach ($_POST['skills'] as $skill_id) {
                $pdo->prepare("INSERT INTO opportunity_skills (opportunity_id, skill_id) VALUES (?,?)")->execute([$opp_id, $skill_id]);
            }
        }
        
        $success = "Opportunity posted!";
    } else {
        $error = "Failed to post.";
    }
}

$skills = $pdo->query("SELECT * FROM skills ORDER BY category, skill_name")->fetchAll();

$page_title = 'Post Opportunity';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Post New Opportunity</h2>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white"><h5>Opportunity Details</h5></div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-2"><label>Position Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="row">
                        <div class="col-md-6 mb-2"><label>Type *</label><select name="type" class="form-control"><option value="internship">Internship</option><option value="attachment">Attachment</option></select></div>
                        <div class="col-md-6 mb-2"><label>Location</label><input type="text" name="location" class="form-control" placeholder="e.g., Nairobi, Remote"></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-2"><label>Duration *</label><input type="text" name="duration" class="form-control" placeholder="e.g., 3 months" required></div>
                        <div class="col-md-6 mb-2"><label>Stipend</label><input type="text" name="stipend" class="form-control" placeholder="e.g., KSh 10,000/month"></div>
                    </div>
                    <div class="mb-2"><label>Deadline *</label><input type="date" name="deadline" class="form-control" required></div>
                    <div class="mb-2"><label>Description *</label><textarea name="description" class="form-control" rows="5" required></textarea></div>
                    <div class="mb-2"><label>Requirements</label><textarea name="requirements" class="form-control" rows="3"></textarea></div>
                    <div class="mb-2"><label>Required Skills</label>
                        <div class="row">
                            <?php 
                            $cats = [];
                            foreach($skills as $s) $cats[$s['category']][] = $s;
                            foreach($cats as $cat => $sk): ?>
                                <div class="col-md-4">
                                    <strong><?php echo $cat; ?></strong><br>
                                    <?php foreach($sk as $s): ?>
                                        <div class="form-check"><input type="checkbox" name="skills[]" value="<?php echo $s['skill_id']; ?>" class="form-check-input"> <label class="form-check-label"><?php echo $s['skill_name']; ?></label></div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Post Opportunity</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white"><h5>Tips</h5></div>
            <div class="card-body">
                <ul class="small">
                    <li>Be specific about responsibilities</li>
                    <li>Mention learning opportunities</li>
                    <li>Add relevant skills for better AI matching</li>
                    <li>Set realistic deadlines</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>