<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];
$message = '';

$stmt = $pdo->prepare("SELECT * FROM employers WHERE user_id=?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['company_name']);
    $email = trim($_POST['company_email']);
    $phone = trim($_POST['company_phone']);
    $address = trim($_POST['company_address']);
    $desc = trim($_POST['description']);
    
    $stmt = $pdo->prepare("UPDATE employers SET company_name=?, company_email=?, company_phone=?, company_address=?, description=? WHERE employer_id=?");
    if ($stmt->execute([$name, $email, $phone, $address, $desc, $employer_id])) {
        $message = "Profile updated!";
    }
}

$page_title = 'Company Profile';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Company Profile</h2>
        <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white"><h5>Company Information</h5></div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-2"><label>Company Name *</label><input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($employer['company_name']); ?>" required></div>
                    <div class="mb-2"><label>Company Email</label><input type="email" name="company_email" class="form-control" value="<?php echo $employer['company_email']; ?>"></div>
                    <div class="mb-2"><label>Phone</label><input type="tel" name="company_phone" class="form-control" value="<?php echo $employer['company_phone']; ?>"></div>
                    <div class="mb-2"><label>Address</label><textarea name="company_address" class="form-control" rows="2"><?php echo htmlspecialchars($employer['company_address']); ?></textarea></div>
                    <div class="mb-2"><label>Company Description</label><textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($employer['description']); ?></textarea></div>
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-info text-white"><h5>Account Status</h5></div>
            <div class="card-body">
                <p><strong>Status:</strong> <span class="badge bg-success"><?php echo ucfirst($employer['verified']?'Verified':'Pending'); ?></span></p>
                <p><strong>Member since:</strong> <?php echo date('M d, Y'); ?></p>
                <hr>
                <p class="small text-muted">Complete your profile to attract more applicants!</p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>