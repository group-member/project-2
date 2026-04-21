<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('admin');

$user_id = $_SESSION['user_id'];

// Handle sending broadcast notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_broadcast'])) {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $target_role = $_POST['target_role'];
    
    if (empty($title) || empty($message)) {
        $error = "Please fill in both title and message.";
    } else {
        if ($target_role == 'all') {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE status = 'active'");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            foreach ($users as $user) {
                addNotification($user['user_id'], $title, $message, '');
            }
            $success = "Notification sent to all active users.";
        } else {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE role = ? AND status = 'active'");
            $stmt->execute([$target_role]);
            $users = $stmt->fetchAll();
            
            foreach ($users as $user) {
                addNotification($user['user_id'], $title, $message, '');
            }
            $success = "Notification sent to all " . ucfirst($target_role) . "s.";
        }
        
        // Log the action
        $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, 'Broadcast Notification', "Sent to: $target_role - $title"]);
    }
}

// Get all notifications (latest first)
$stmt = $pdo->prepare("
    SELECT n.*, u.email, 
           CASE 
               WHEN u.role = 'student' THEN s.full_name
               WHEN u.role = 'employer' THEN e.company_name
               ELSE 'Admin'
           END as user_name
    FROM notifications n
    JOIN users u ON n.user_id = u.user_id
    LEFT JOIN students s ON u.user_id = s.user_id
    LEFT JOIN employers e ON u.user_id = e.user_id
    ORDER BY n.created_at DESC
    LIMIT 100
");
$stmt->execute();
$notifications = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->query("SELECT COUNT(*) FROM notifications");
$total_notifications = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0");
$unread_notifications = $stmt->fetchColumn();

$page_title = 'Manage Notifications';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Manage Notifications</h2>
        <p>Send broadcast messages and view notification history</p>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5><i class="bi bi-megaphone"></i> Send Broadcast Notification</h5>
            </div>
            <div class="card-body">
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if(isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="title" class="form-label">Notification Title *</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message *</label>
                        <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="target_role" class="form-label">Target Audience *</label>
                        <select class="form-control" id="target_role" name="target_role" required>
                            <option value="all">All Users</option>
                            <option value="student">Students Only</option>
                            <option value="employer">Employers Only</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="send_broadcast" class="btn btn-primary w-100">
                        <i class="bi bi-send"></i> Send Notification
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header bg-info text-white">
                <h5><i class="bi bi-bar-chart"></i> Statistics</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h3><?php echo $total_notifications; ?></h3>
                        <p class="text-muted">Total Notifications</p>
                    </div>
                    <div class="col-6">
                        <h3><?php echo $unread_notifications; ?></h3>
                        <p class="text-muted">Unread</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-7">
        <div class="card">
            <div class="card-header bg-warning">
                <h5><i class="bi bi-clock-history"></i> Recent Notifications</h5>
            </div>
            <div class="card-body">
                <?php if(count($notifications) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>To</th>
                                    <th>Title</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($notifications as $notif): ?>
                                    <tr>
                                        <td><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></td>
                                        <td>
                                            <small>
                                                <?php echo htmlspecialchars($notif['user_name']); ?>
                                                <br>
                                                <span class="badge bg-<?php 
                                                    $role = $notif['role'] ?? 'unknown';
                                                    echo $role == 'student' ? 'primary' : ($role == 'employer' ? 'success' : 'danger');
                                                ?>">
                                                    <?php echo ucfirst($role ?? 'unknown'); ?>
                                                </span>
                                            </small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                                            <br>
                                            <small><?php echo substr(htmlspecialchars($notif['message']), 0, 50); ?>...</small>
                                        </td>
                                        <td>
                                            <?php if($notif['is_read']): ?>
                                                <span class="badge bg-success">Read</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Unread</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center">No notifications sent yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>