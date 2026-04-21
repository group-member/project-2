<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('employer');

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT employer_id FROM employers WHERE user_id=?");
$stmt->execute([$user_id]);
$employer = $stmt->fetch();
$employer_id = $employer['employer_id'];

// Handle status change
if (isset($_POST['change_status'])) {
    $opp_id = $_POST['opportunity_id'];
    $status = $_POST['new_status'];
    $pdo->prepare("UPDATE opportunities SET status=? WHERE opportunity_id=? AND employer_id=?")->execute([$status, $opp_id, $employer_id]);
}

// Handle delete
if (isset($_POST['delete'])) {
    $opp_id = $_POST['opportunity_id'];
    $pdo->prepare("DELETE FROM applications WHERE opportunity_id=?")->execute([$opp_id]);
    $pdo->prepare("DELETE FROM opportunity_skills WHERE opportunity_id=?")->execute([$opp_id]);
    $pdo->prepare("DELETE FROM opportunities WHERE opportunity_id=? AND employer_id=?")->execute([$opp_id, $employer_id]);
}

$stmt = $pdo->prepare("
    SELECT o.*, (SELECT COUNT(*) FROM applications WHERE opportunity_id=o.opportunity_id) as app_count
    FROM opportunities o WHERE o.employer_id=? ORDER BY o.created_at DESC
");
$stmt->execute([$employer_id]);
$opportunities = $stmt->fetchAll();

$page_title = 'Manage Opportunities';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="d-flex justify-content-between">
            <h2>Manage Opportunities</h2>
            <a href="post-opportunity.php" class="btn btn-primary"><i class="bi bi-plus"></i> Post New</a>
        </div>
    </div>
</div>

<div class="row mt-3">
    <div class="col-md-12">
        <?php if(count($opportunities) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr><th>Title</th><th>Type</th><th>Deadline</th><th>Applicants</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($opportunities as $opp): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($opp['title']); ?></strong><br><small><?php echo $opp['duration']; ?></small></td>
                                <td><span class="badge bg-<?php echo $opp['type']=='internship'?'info':'warning'; ?>"><?php echo ucfirst($opp['type']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($opp['deadline'])); ?></td>
                                <td><a href="applicants.php?opportunity_id=<?php echo $opp['opportunity_id']; ?>"><?php echo $opp['app_count']; ?> applicants</a></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="opportunity_id" value="<?php echo $opp['opportunity_id']; ?>">
                                        <select name="new_status" class="form-select form-select-sm" style="width:100px;" onchange="this.form.submit()">
                                            <option value="open" <?php echo $opp['status']=='open'?'selected':''; ?>>Open</option>
                                            <option value="closed" <?php echo $opp['status']=='closed'?'selected':''; ?>>Closed</option>
                                            <option value="filled" <?php echo $opp['status']=='filled'?'selected':''; ?>>Filled</option>
                                        </select>
                                        <input type="hidden" name="change_status" value="1">
                                    </form>
                                </td>
                                <td>
                                    <a href="applicants.php?opportunity_id=<?php echo $opp['opportunity_id']; ?>" class="btn btn-sm btn-info">View Apps</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this opportunity?')">
                                        <input type="hidden" name="opportunity_id" value="<?php echo $opp['opportunity_id']; ?>">
                                        <button type="submit" name="delete" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No opportunities posted yet. <a href="post-opportunity.php">Post your first opportunity</a></div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>