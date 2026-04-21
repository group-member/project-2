<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('student');

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get student details
$stmt = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: profile.php');
    exit();
}

$student_id = $student['student_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $course = trim($_POST['course']);
    $year_of_study = $_POST['year_of_study'];
    $phone = trim($_POST['phone']);
    $bio = trim($_POST['bio']);
    
    $stmt = $pdo->prepare("UPDATE students SET full_name = ?, course = ?, year_of_study = ?, phone = ?, bio = ? WHERE student_id = ?");
    if ($stmt->execute([$full_name, $course, $year_of_study, $phone, $bio, $student_id])) {
        $success = "Profile updated successfully!";
        
        // Refresh student data
        $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
    } else {
        $error = "Failed to update profile.";
    }
}

$page_title = 'Edit Profile';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Edit Profile</h2>
        <p>Update your personal information</p>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-pencil-square"></i> Personal Information</h5>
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
                        <label for="reg_no" class="form-label">Registration Number</label>
                        <input type="text" class="form-control" value="<?php echo $student['reg_no']; ?>" readonly>
                        <small class="text-muted">Registration number cannot be changed</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="full_name" class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="course" class="form-label">Course *</label>
                        <input type="text" class="form-control" id="course" name="course" value="<?php echo htmlspecialchars($student['course']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="year_of_study" class="form-label">Year of Study *</label>
                        <select class="form-control" id="year_of_study" name="year_of_study" required>
                            <option value="1" <?php echo $student['year_of_study'] == 1 ? 'selected' : ''; ?>>1st Year</option>
                            <option value="2" <?php echo $student['year_of_study'] == 2 ? 'selected' : ''; ?>>2nd Year</option>
                            <option value="3" <?php echo $student['year_of_study'] == 3 ? 'selected' : ''; ?>>3rd Year</option>
                            <option value="4" <?php echo $student['year_of_study'] == 4 ? 'selected' : ''; ?>>4th Year</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo $student['phone']; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="bio" class="form-label">Bio / About Me</label>
                        <textarea class="form-control" id="bio" name="bio" rows="4"><?php echo htmlspecialchars($student['bio']); ?></textarea>
                        <small class="text-muted">Tell employers about yourself, your interests, and career goals</small>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="profile.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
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
                <ul class="list-unstyled">
                    <li><i class="bi bi-check-circle-fill text-success"></i> Complete your profile to get better matches</li>
                    <li><i class="bi bi-check-circle-fill text-success"></i> Add your skills for accurate matching</li>
                    <li><i class="bi bi-check-circle-fill text-success"></i> Upload your CV and introductory letter</li>
                    <li><i class="bi bi-check-circle-fill text-success"></i> Keep your contact information up to date</li>
                </ul>
                <hr>
                <div class="progress mb-2">
                    <?php
                    $completion = 0;
                    if($student['full_name']) $completion += 20;
                    if($student['course']) $completion += 20;
                    if($student['year_of_study']) $completion += 20;
                    if($student['phone']) $completion += 10;
                    if($student['bio']) $completion += 10;
                    if($student['cv_path']) $completion += 10;
                    if($student['intro_letter_path']) $completion += 10;
                    ?>
                    <div class="progress-bar bg-success" style="width: <?php echo $completion; ?>%"><?php echo $completion; ?>%</div>
                </div>
                <small class="text-muted">Profile completion: <?php echo $completion; ?>%</small>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>