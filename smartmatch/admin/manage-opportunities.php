<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole('admin');

// Handle delete
if (isset($_POST['delete'])) {
    $opp_id = $_POST['opportunity_id'];
    $pdo->prepare("DELETE FROM applications WHERE opportunity_id=?")->execute([$opp_id]);
    $pdo->prepare("DELETE FROM opportunity_skills WHERE opportunity_id=?")->execute([$opp_id]);
    $pdo->prepare("DELETE FROM opportunities WHERE opportunity_id=?")->execute([$opp_id]);
}

$search = $_GET['search'] ?? '';
$sql = "SELECT o.*, e.company_name, (SELECT COUNT(*) FROM applications WHERE opportunity_id=o.opportunity_id) as app_count FROM opportunities o JOIN employers e ON o.employer_id=e.employer_id";
if ($search) $sql .= " WHERE o.title LIKE '%$search%' OR e.company_name LIKE '%$search%'";
$sql .= " ORDER BY o.created_at DESC";
$opportunities = $pdo->query($sql)->fetchAll();

$page_title = 'Manage Opportunities';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>All Opportunities</h2>
        <form method="GET" class="mb-3"><div class="row"><div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>"></div><div class="col-md-2"><button type="submit" class="btn btn-primary">Search</button></div></div></form>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-dark"><tr><th>Title</th><th>Company</th><th>Type</th><th>Deadline</th><th>Applicants</th><th>Status</th><th>Posted</th><th></th></tr></thead>
                <tbody>
                    <?php foreach($opportunities as $opp): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($opp['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($opp['company_name']); ?></td>
                            <td><span class="badge bg-<?php echo $opp['type']=='internship'?'info':'warning'; ?>"><?php echo ucfirst($opp['type']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($opp['deadline'])); ?></td>
                            <td><?php echo $opp['app_count']; ?></td>
                            <td><span class="badge bg-<?php echo $opp['status']=='open'?'success':'secondary'; ?>"><?php echo ucfirst($opp['status']); ?></span></td>
                            <td><?php echo date('M d', strtotime($opp['created_at'])); ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Delete?')">
                                    <input type="hidden" name="opportunity_id" value="<?php echo $opp['opportunity_id']; ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>