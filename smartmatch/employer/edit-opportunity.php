<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];
$opportunity_id = $_GET['id'] ?? 0;

// Get employer ID
$stmt = $pdo->prepare("SELECT employer_id FROM employers WHERE user_id = ?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

// Get opportunity details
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

// Get opportunity skills
$stmt = $pdo->prepare("
    SELECT skill_id FROM opportunity_skills 
    WHERE opportunity_id = ?
");
$stmt->execute([$opportunity_id]);
$opportunity_skills = $stmt->fetchAll(PDO::FETCH_COLUMN);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $type = $_POST['type'];
    $location = trim($_POST['location']);
    $duration = trim($_POST['duration']);
    $stipend = trim($_POST['stipend']);
    $requirements = trim($_POST['requirements']);
    $deadline = $_POST['deadline'];
    
    if (empty($title) || empty($description) || empty($duration) || empty($deadline)) {
        $error = "Please fill in all required fields.";
    } else {
        $stmt = $pdo->prepare("
            UPDATE opportunities 
            SET title = ?, description = ?, type = ?, location = ?, 
                duration = ?, stipend = ?, requirements = ?, deadline = ?
            WHERE opportunity_id = ? AND employer_id = ?
        ");
        
        if ($stmt->execute([$title, $description, $type, $location, $duration, $stipend, $requirements, $deadline, $opportunity_id, $employer_id])) {
            // Update skills
            $stmt = $pdo->prepare("DELETE FROM opportunity_skills WHERE opportunity_id = ?");
            $stmt->execute([$opportunity_id]);
            
            if (isset($_POST['skills']) && is_array($_POST['skills'])) {
                foreach ($_POST['skills'] as $skill_id) {
                    $stmt = $pdo->prepare("INSERT INTO opportunity_skills (opportunity_id, skill_id) VALUES (?, ?)");
                    $stmt->execute([$opportunity_id, $skill_id]);
                }
            }
            
            $success = "Opportunity updated successfully!";
            
            // Refresh opportunity data
            $stmt = $pdo->prepare("SELECT * FROM opportunities WHERE opportunity_id = ?");
            $stmt->execute([$opportunity_id]);
            $opportunity = $stmt->fetch();
        } else {
            $error = "Failed to update opportunity. Please try again.";
        }
    }
}

// Get all skills
$stmt = $pdo->query("SELECT * FROM skills ORDER BY category, skill_name");
$all_skills = $stmt->fetchAll();

$page_title = 'Edit Opportunity';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Edit Opportunity</h2>
        <p>Update your internship or attachment posting</p>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-pencil-square"></i> Edit Opportunity Details</h5>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Position Title *</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($opportunity['title']); ?>" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="type" class="form-label">Type *</label>
                            <select class="form-control" id="type" name="type" required>
                                <option value="internship" <?php echo $opportunity['type'] == 'internship' ? 'selected' : ''; ?>>Internship</option>
                                <option value="attachment" <?php echo $opportunity['type'] == 'attachment' ? 'selected' : ''; ?>>Attachment</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location" value="<?php echo htmlspecialchars($opportunity['location']); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="duration" class="form-label">Duration *</label>
                            <input type="text" class="form-control" id="duration" name="duration" placeholder="e.g., 3 months, 6 months" value="<?php echo htmlspecialchars($opportunity['duration']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="stipend" class="form-label">Stipend (if any)</label>
                            <input type="text" class="form-control" id="stipend" name="stipend" placeholder="e.g., KSh 10,000/month" value="<?php echo htmlspecialchars($opportunity['stipend']); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="deadline" class="form-label">Application Deadline *</label>
                        <input type="date" class="form-control" id="deadline" name="deadline" value="<?php echo $opportunity['deadline']; ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Job Description *</label>
                        <textarea class="form-control" id="description" name="description" rows="5" required><?php echo htmlspecialchars($opportunity['description']); ?></textarea>
                        <small class="text-muted">Describe the role, responsibilities, and what the intern will learn.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="requirements" class="form-label">Requirements</label>
                        <textarea class="form-control" id="requirements" name="requirements" rows="3"><?php echo htmlspecialchars($opportunity['requirements']); ?></textarea>
                        <small class="text-muted">List any specific requirements (e.g., GPA, specific skills, etc.)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Required Skills</label>
                        <div class="row">
                            <?php 
                            $categories = [];
                            foreach($all_skills as $skill) {
                                $categories[$skill['category']][] = $skill;
                            }
                            foreach($categories as $category => $skills): 
                            ?>
                                <div class="col-md-4">
                                    <strong><?php echo $category; ?></strong><br>
                                    <?php foreach($skills as $skill): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="skills[]" value="<?php echo $skill['skill_id']; ?>" 
                                                id="skill_<?php echo $skill['skill_id']; ?>"
                                                <?php echo in_array($skill['skill_id'], $opportunity_skills) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="skill_<?php echo $skill['skill_id']; ?>">
                                                <?php echo $skill['skill_name']; ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="manage-opportunities.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Opportunity</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-info-circle"></i> Tips</h5>
            </div>
            <div class="card-body">
                <ul>
                    <li>Be specific about the role and responsibilities</li>
                    <li>Mention learning opportunities for students</li>
                    <li>Include clear expectations and requirements</li>
                    <li>Set a realistic deadline for applications</li>
                    <li>Add relevant skills to help with matching</li>
                </ul>
                <hr>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>Note:</strong> Changes will be visible to students immediately.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>