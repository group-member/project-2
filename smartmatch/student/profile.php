<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('student');

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Get student
$stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$student_id = $student['student_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $course = trim($_POST['course']);
    $year = $_POST['year_of_study'];
    $phone = trim($_POST['phone']);
    $bio = trim($_POST['bio']);
    
    $stmt = $pdo->prepare("UPDATE students SET full_name=?, course=?, year_of_study=?, phone=?, bio=? WHERE student_id=?");
    if ($stmt->execute([$full_name, $course, $year, $phone, $bio, $student_id])) {
        $message = "Profile updated!";
    } else {
        $error = "Update failed.";
    }
}

// Handle skill add
if (isset($_POST['add_skill'])) {
    $skill_id = $_POST['skill_id'];
    $proficiency = $_POST['proficiency'];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO student_skills (student_id, skill_id, proficiency) VALUES (?, ?, ?)");
    if ($stmt->execute([$student_id, $skill_id, $proficiency])) {
        $message = "Skill added!";
    }
}

// Handle skill remove
if (isset($_POST['remove_skill'])) {
    $skill_id = $_POST['skill_id'];
    $stmt = $pdo->prepare("DELETE FROM student_skills WHERE student_id=? AND skill_id=?");
    $stmt->execute([$student_id, $skill_id]);
    $message = "Skill removed.";
}

// Handle file uploads
if (isset($_FILES['cv']) && $_FILES['cv']['error'] == 0) {
    $upload_dir = UPLOAD_PATH . 'students/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
    
    $ext = pathinfo($_FILES['cv']['name'], PATHINFO_EXTENSION);
    $filename = $student_id . '_cv_' . time() . '.' . $ext;
    
    if (move_uploaded_file($_FILES['cv']['tmp_name'], $upload_dir . $filename)) {
        $stmt = $pdo->prepare("UPDATE students SET cv_path=? WHERE student_id=?");
$stmt->execute([$filename, $student_id]);
        $message = "CV uploaded!";
    }
}

if (isset($_FILES['letter']) && $_FILES['letter']['error'] == 0) {
    $upload_dir = UPLOAD_PATH . 'students/';
    $ext = pathinfo($_FILES['letter']['name'], PATHINFO_EXTENSION);
    $filename = $student_id . '_letter_' . time() . '.' . $ext;
    
    if (move_uploaded_file($_FILES['letter']['tmp_name'], $upload_dir . $filename)) {
        $stmt = $pdo->prepare("UPDATE students SET letter_path=? WHERE student_id=?");
$stmt->execute([$filename, $student_id]);
        $message = "Letter uploaded!";
    }
}

// Get all skills
$skills = $pdo->query("SELECT * FROM skills ORDER BY category, skill_name")->fetchAll();

// Get student's skills
$stmt = $pdo->prepare("
    SELECT s.*, ss.proficiency 
    FROM student_skills ss 
    JOIN skills s ON ss.skill_id = s.skill_id 
    WHERE ss.student_id=?
");
$stmt->execute([$student_id]);
$my_skills = $stmt->fetchAll();

// Check profile completeness
$has_basic = $student['full_name'] && $student['course'] && $student['year_of_study'];
$has_skills = count($my_skills) >= 3;
$has_docs = $student['cv_path'] && $student['letter_path'];
$complete = $has_basic && $has_skills && $has_docs;

if ($complete && !$student['profile_complete']) {
    $pdo->prepare("UPDATE students SET profile_complete=1 WHERE student_id=?")->execute([$student_id]);
    $student['profile_complete'] = true;
}

$page_title = 'My Profile';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>My Profile</h2>
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Progress -->
        <div class="alert alert-info">
            <h6>Profile Completion</h6>
            <div class="progress mb-2">
                <?php $progress = ($has_basic ? 40 : 0) + ($has_skills ? 30 : 0) + ($has_docs ? 30 : 0); ?>
                <div class="progress-bar bg-success" style="width: <?php echo $progress; ?>%"><?php echo $progress; ?>%</div>
            </div>
            <div class="row">
                <div class="col-md-4">✓ Basic Info: <?php echo $has_basic ? 'Done' : 'Pending'; ?></div>
                <div class="col-md-4">✓ Skills (3+): <?php echo count($my_skills); ?>/3</div>
                <div class="col-md-4">✓ Documents: <?php echo ($student['cv_path'] ? 'CV ✓' : 'CV ✗') . ' | ' . ($student['letter_path'] ? 'Letter ✓' : 'Letter ✗'); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Basic Info -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-person"></i> Basic Information</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-2"><label>Registration No</label><input type="text" class="form-control" value="<?php echo $student['reg_no']; ?>" readonly></div>
                    <div class="mb-2"><label>Full Name *</label><input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($student['full_name']); ?>" required></div>
                    <div class="mb-2"><label>Course *</label><input type="text" name="course" class="form-control" value="<?php echo htmlspecialchars($student['course']); ?>" required></div>
                    <div class="mb-2"><label>Year of Study *</label>
                        <select name="year_of_study" class="form-control">
                            <?php for($i=1;$i<=4;$i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $student['year_of_study']==$i?'selected':''; ?>><?php echo $i; ?>th Year</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="mb-2"><label>Phone</label><input type="tel" name="phone" class="form-control" value="<?php echo $student['phone']; ?>"></div>
                    <div class="mb-2"><label>Bio</label><textarea name="bio" class="form-control" rows="3"><?php echo htmlspecialchars($student['bio']); ?></textarea></div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Skills & Documents -->
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header bg-success text-white">
                <h5><i class="bi bi-tags"></i> My Skills</h5>
            </div>
            <div class="card-body">
                <?php if(count($my_skills) > 0): ?>
                    <?php foreach($my_skills as $skill): ?>
                        <span class="badge bg-primary me-1 mb-1 p-2">
                            <?php echo $skill['skill_name']; ?> (Lv<?php echo $skill['proficiency']; ?>)
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="skill_id" value="<?php echo $skill['skill_id']; ?>">
                                <button type="submit" name="remove_skill" class="btn-close btn-close-white ms-1" style="font-size:8px;"></button>
                            </form>
                        </span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No skills added.</p>
                <?php endif; ?>
                <hr>
                <form method="POST" class="row g-2">
                    <div class="col-md-7">
                        <select name="skill_id" class="form-control" required>
                            <option value="">Select skill</option>
                            <?php 
                            $my_ids = array_column($my_skills, 'skill_id');
                            foreach($skills as $s): 
                                if(!in_array($s['skill_id'], $my_ids)):
                            ?>
                                <option value="<?php echo $s['skill_id']; ?>"><?php echo $s['skill_name']; ?> (<?php echo $s['category']; ?>)</option>
                            <?php endif; endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="proficiency" class="form-control">
                            <option value="1">1-Beginner</option><option value="2">2-Basic</option>
                            <option value="3" selected>3-Intermediate</option><option value="4">4-Advanced</option>
                            <option value="5">5-Expert</option>
                        </select>
                    </div>
                    <div class="col-md-2"><button type="submit" name="add_skill" class="btn btn-primary w-100">Add</button></div>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-file-earmark-text"></i> Documents</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-2">
                        <label>CV/Resume *</label>
                        <input type="file" name="cv" class="form-control" accept=".pdf,.doc,.docx">
                        <?php if($student['cv_path']): ?>
                            <small class="text-success">✓ Uploaded: <?php echo $student['cv_path']; ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="mb-2">
                        <label>Introductory Letter *</label>
                        <input type="file" name="letter" class="form-control" accept=".pdf,.doc,.docx">
                        <?php if($student['letter_path']): ?>
                            <small class="text-success">✓ Uploaded: <?php echo $student['letter_path']; ?></small>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-info">Upload Documents</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>