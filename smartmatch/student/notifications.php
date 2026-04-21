<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('student');

$user_id = $_SESSION['user_id'];

if (isset($_POST['mark_all'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$user_id]);
    header('Location: notifications.php');
    exit();
}

if (isset($_GET['read'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?")->execute([$_GET['read'], $user_id]);
    header('Location: notifications.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$page_title = 'Notifications';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between">
            <h2>Notifications</h2>
            <?php if(count($notifications) > 0): ?>
                <form method="POST"><button type="submit" name="mark_all" class="btn btn-sm btn-primary">Mark All Read</button></form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <?php if(count($notifications) > 0): ?>
            <div class="list-group">
                <?php foreach($notifications as $n): ?>
                    <div class="list-group-item <?php echo !$n['is_read'] ? 'bg-light' : ''; ?>">
                        <div class="d-flex justify-content-between">
                            <h6><?php echo htmlspecialchars($n['title']); ?></h6>
                            <small><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></small>
                        </div>
                        <p class="mb-1"><?php echo htmlspecialchars($n['message']); ?></p>
                        <?php if(!$n['is_read']): ?>
                            <a href="?read=<?php echo $n['notification_id']; ?>" class="btn btn-sm btn-outline-primary mt-1">Mark Read</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No notifications</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>