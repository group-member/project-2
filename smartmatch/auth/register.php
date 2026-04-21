<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . $_SESSION['role'] . '/dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    $reg_no = strtoupper(trim($_POST['reg_no']));
    $full_name = trim($_POST['full_name']);
    $course = trim($_POST['course']);
    $year = $_POST['year_of_study'];
    $phone = trim($_POST['phone']);
    
    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email already registered.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, 'student', 'pending')");
            if ($stmt->execute([$email, $hashed])) {
                $user_id = $pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO students (user_id, reg_no, full_name, course, year_of_study, phone) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $reg_no, $full_name, $course, $year, $phone]);
                $success = "Registration successful! Your account is pending admin approval.";
            } else {
                $error = "Registration failed.";
            }
        }
    }
}

$page_title = 'Student Registration';
include '../includes/header.php';
?>

<div class="row justify-content-center mt-4">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-person-plus"></i> Student Registration</h5>
            </div>
            <div class="card-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Registration Number</label>
                            <input type="text" name="reg_no" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Full Name</label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Course</label>
                            <input type="text" name="course" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Year of Study</label>
                            <select name="year_of_study" class="form-control" required>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="form-control">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label>Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Register</button>
                    <div class="text-center mt-3">
    <small>
        Already registered? 
        <a href="login.php">
            <i class="bi bi-box-arrow-in-right me-1"></i> Login here
        </a>
    </small>
</div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>