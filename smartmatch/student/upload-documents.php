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

// Handle file uploads
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload_dir = UPLOAD_PATH . 'students/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Upload CV
    if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] == 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['cv_file']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['cv_file']['name'], PATHINFO_EXTENSION);
            $file_name = $student_id . '_cv_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['cv_file']['tmp_name'], $file_path)) {
                $stmt = $pdo->prepare("UPDATE students SET cv_path = ? WHERE student_id = ?");
                $stmt->execute([$file_name, $student_id]);
                $success = "CV uploaded successfully!";
            } else {
                $error = "Failed to upload CV.";
            }
        } else {
            $error = "Invalid file type. Please upload PDF, DOC, or DOCX files only.";
        }
    }
    
    // Upload Introductory Letter
    if (isset($_FILES['intro_letter']) && $_FILES['intro_letter']['error'] == 0) {
        $allowed_types = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $file_type = $_FILES['intro_letter']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['intro_letter']['name'], PATHINFO_EXTENSION);
            $file_name = $student_id . '_letter_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['intro_letter']['tmp_name'], $file_path)) {
                $stmt = $pdo->prepare("UPDATE students SET intro_letter_path = ? WHERE student_id = ?");
                $stmt->execute([$file_name, $student_id]);
                $success = "Introductory letter uploaded successfully!";
            } else {
                $error = "Failed to upload introductory letter.";
            }
        } else {
            $error = "Invalid file type. Please upload PDF, DOC, or DOCX files only.";
        }
    }
    
    // Upload Insurance
    if (isset($_FILES['insurance']) && $_FILES['insurance']['error'] == 0) {
        $allowed_types = ['application/pdf', 'image/jpeg', 'image/png'];
        $file_type = $_FILES['insurance']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['insurance']['name'], PATHINFO_EXTENSION);
            $file_name = $student_id . '_insurance_' . time() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['insurance']['tmp_name'], $file_path)) {
                $stmt = $pdo->prepare("UPDATE students SET insurance_path = ? WHERE student_id = ?");
                $stmt->execute([$file_name, $student_id]);
                $success = "Insurance document uploaded successfully!";
            } else {
                $error = "Failed to upload insurance document.";
            }
        } else {
            $error = "Invalid file type. Please upload PDF, JPG, or PNG files only.";
        }
    }
    
    // Check profile completeness after uploads
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $updated_student = $stmt->fetch();
    
    if ($updated_student['full_name'] && $updated_student['course'] && $updated_student['year_of_study'] && 
        $updated_student['cv_path'] && $updated_student['intro_letter_path']) {
        $stmt = $pdo->prepare("UPDATE students SET profile_complete = TRUE WHERE student_id = ?");
        $stmt->execute([$student_id]);
    }
}

$page_title = 'Upload Documents';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Upload Documents</h2>
        <p>Upload your CV, introductory letter, and insurance documents</p>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-cloud-upload"></i> Document Upload</h5>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label for="cv_file" class="form-label fw-bold">Curriculum Vitae (CV) *</label>
                        <input type="file" class="form-control" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx">
                        <?php if($student['cv_path']): ?>
                            <div class="mt-2">
                                <span class="badge bg-success">Current file: <?php echo $student['cv_path']; ?></span>
                                <br>
                                <small class="text-muted">Upload a new file to replace the current one</small>
                            </div>
                        <?php else: ?>
                            <small class="text-muted">Accepted formats: PDF, DOC, DOCX (Max 5MB)</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="intro_letter" class="form-label fw-bold">Introductory Letter *</label>
                        <input type="file" class="form-control" id="intro_letter" name="intro_letter" accept=".pdf,.doc,.docx">
                        <?php if($student['intro_letter_path']): ?>
                            <div class="mt-2">
                                <span class="badge bg-success">Current file: <?php echo $student['intro_letter_path']; ?></span>
                                <br>
                                <small class="text-muted">Upload a new file to replace the current one</small>
                            </div>
                        <?php else: ?>
                            <small class="text-muted">Accepted formats: PDF, DOC, DOCX (Max 5MB)</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mb-4">
                        <label for="insurance" class="form-label fw-bold">Insurance Cover (Optional)</label>
                        <input type="file" class="form-control" id="insurance" name="insurance" accept=".pdf,.jpg,.jpeg,.png">
                        <?php if($student['insurance_path']): ?>
                            <div class="mt-2">
                                <span class="badge bg-success">Current file: <?php echo $student['insurance_path']; ?></span>
                                <br>
                                <small class="text-muted">Upload a new file to replace the current one</small>
                            </div>
                        <?php else: ?>
                            <small class="text-muted">Accepted formats: PDF, JPG, PNG (Max 5MB)</small>
                        <?php endif; ?>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Important:</strong> All documents must be clear and up-to-date. Incomplete documents may delay your application process.
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="profile.php" class="btn btn-secondary">Back to Profile</a>
                        <button type="submit" class="btn btn-primary">Upload Documents</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-file-earmark-text"></i> Document Guidelines</h5>
            </div>
            <div class="card-body">
                <h6>CV Guidelines:</h6>
                <ul>
                    <li>Include your education background</li>
                    <li>List relevant skills and experience</li>
                    <li>Include any projects or achievements</li>
                    <li>Keep it to 2-3 pages maximum</li>
                </ul>
                
                <h6>Introductory Letter:</h6>
                <ul>
                    <li>Address to the potential employer</li>
                    <li>Explain why you're interested</li>
                    <li>Highlight your key strengths</li>
                    <li>Include your contact information</li>
                </ul>
                
                <h6>Insurance:</h6>
                <ul>
                    <li>Valid medical insurance cover</li>
                    <li>Clear copy of the insurance card</li>
                    <li>Ensure it's valid during attachment period</li>
                </ul>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-exclamation-triangle"></i> Required Documents</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>CV:</span>
                    <?php if($student['cv_path']): ?>
                        <span class="text-success"><i class="bi bi-check-circle"></i> Uploaded</span>
                    <?php else: ?>
                        <span class="text-danger"><i class="bi bi-x-circle"></i> Missing</span>
                    <?php endif; ?>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Introductory Letter:</span>
                    <?php if($student['intro_letter_path']): ?>
                        <span class="text-success"><i class="bi bi-check-circle"></i> Uploaded</span>
                    <?php else: ?>
                        <span class="text-danger"><i class="bi bi-x-circle"></i> Missing</span>
                    <?php endif; ?>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <strong>Status:</strong>
                    <?php if($student['cv_path'] && $student['intro_letter_path']): ?>
                        <span class="text-success">Ready to apply!</span>
                    <?php else: ?>
                        <span class="text-warning">Complete documents to apply</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>