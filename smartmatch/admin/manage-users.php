<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('admin');

// Handle actions
if (isset($_GET['approve'])) {
    $pdo->prepare("UPDATE users SET status='active' WHERE user_id=?")->execute([$_GET['approve']]);
    header('Location: manage-users.php');
    exit();
}
if (isset($_GET['reject'])) {
    $pdo->prepare("DELETE FROM users WHERE user_id=?")->execute([$_GET['reject']]);
    header('Location: manage-users.php');
    exit();
}
if (isset($_GET['suspend'])) {
    $pdo->prepare("UPDATE users SET status='inactive' WHERE user_id=?")->execute([$_GET['suspend']]);
    header('Location: manage-users.php');
    exit();
}

$filter = $_GET['filter'] ?? 'all';
$sql = "SELECT u.*, CASE WHEN u.role='student' THEN s.full_name ELSE e.company_name END as name FROM users u LEFT JOIN students s ON u.user_id=s.user_id LEFT JOIN employers e ON u.user_id=e.user_id";
if ($filter != 'all') $sql .= " WHERE u.status='$filter'";
$sql .= " ORDER BY u.created_at DESC";
$users = $pdo->query($sql)->fetchAll();

$page_title = 'Manage Users';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Manage Users</h2>
        <div class="mb-3">
            <a href="?filter=all" class="btn btn-sm btn-outline-primary">All</a>
            <a href="?filter=pending" class="btn btn-sm btn-outline-warning">Pending</a>
            <a href="?filter=active" class="btn btn-sm btn-outline-success">Active</a>
            <a href="?filter=inactive" class="btn btn-sm btn-outline-secondary">Inactive</a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark"><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($u['name']); ?></td>
                            <td><?php echo $u['email']; ?></td>
                            <td><span class="badge bg-<?php echo $u['role']=='admin'?'danger':($u['role']=='employer'?'success':'primary'); ?>"><?php echo ucfirst($u['role']); ?></span></td>
                            <td><span class="badge bg-<?php echo $u['status']=='active'?'success':($u['status']=='pending'?'warning':'secondary'); ?>"><?php echo ucfirst($u['status']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                            <td>
                                <?php if($u['status']=='pending'): ?>
                                    <a href="?approve=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-success" onclick="return confirm('Approve?')">Approve</a>
                                    <a href="?reject=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Reject?')">Reject</a>
                                <?php elseif($u['status']=='active' && $u['role']!='admin'): ?>
                                    <a href="?suspend=<?php echo $u['user_id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Suspend?')">Suspend</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>