<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../api/ml_match.php';

requireRole('student');

$user_id = $_SESSION['user_id'];
$ml = new MLMatcher();

$stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id=?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();
$student_id = $student['student_id'];

// Filters
$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? '';
$location = $_GET['location'] ?? '';

$sql = "SELECT o.*, e.company_name FROM opportunities o JOIN employers e ON o.employer_id = e.employer_id WHERE o.status='open'";
$params = [];

if ($search) {
    $sql .= " AND (o.title LIKE ? OR o.description LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($type) { $sql .= " AND o.type=?"; $params[] = $type; }
if ($location) { $sql .= " AND o.location LIKE ?"; $params[] = "%$location%"; }

$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$opportunities = $stmt->fetchAll();

// Add ML scores and check applied
foreach ($opportunities as &$opp) {
    $opp['ml_score'] = $ml->predictMatch($student_id, $opp['opportunity_id']);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=? AND opportunity_id=?");
    $stmt->execute([$student_id, $opp['opportunity_id']]);
    $opp['applied'] = $stmt->fetchColumn() > 0;
}

$page_title = 'Opportunities';
include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <h2>Available Opportunities</h2>
    </div>
</div>

<!-- Filters -->
<div class="row mb-4">
    <div class="col-md-12">
        <form method="GET" class="row g-2">
            <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>"></div>
            <div class="col-md-2">
                <select name="type" class="form-control">
                    <option value="">All Types</option>
                    <option value="internship" <?php echo $type=='internship'?'selected':''; ?>>Internship</option>
                    <option value="attachment" <?php echo $type=='attachment'?'selected':''; ?>>Attachment</option>
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="location" class="form-control" placeholder="Location" value="<?php echo htmlspecialchars($location); ?>"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Search</button></div>
            <div class="col-md-2"><a href="opportunities.php" class="btn btn-secondary w-100">Reset</a></div>
        </form>
    </div>
</div>

<!-- Results -->
<div class="row">
    <?php if(count($opportunities) > 0): ?>
        <?php foreach($opportunities as $opp): ?>
            <div class="col-md-6 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h5><?php echo htmlspecialchars($opp['title']); ?></h5>
                            <span class="badge bg-<?php echo $opp['type']=='internship'?'info':'warning'; ?>"><?php echo ucfirst($opp['type']); ?></span>
                        </div>
                        <p class="text-muted"><i class="bi bi-building"></i> <?php echo $opp['company_name']; ?> | <i class="bi bi-geo-alt"></i> <?php echo $opp['location'] ?? 'Remote'; ?></p>
                        <p><?php echo substr($opp['description'], 0, 120); ?>...</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="badge bg-<?php echo $opp['ml_score']>=70?'success':($opp['ml_score']>=40?'warning':'secondary'); ?>">
                                    AI Match: <?php echo round($opp['ml_score']); ?>%
                                </span>
                                <small class="text-muted ms-2">Deadline: <?php echo date('M d', strtotime($opp['deadline'])); ?></small>
                            </div>
                            <?php if($opp['applied']): ?>
                                <button class="btn btn-secondary btn-sm" disabled>Applied</button>
                            <?php else: ?>
                                <a href="apply.php?id=<?php echo $opp['opportunity_id']; ?>" class="btn btn-primary btn-sm">Apply Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-md-12"><div class="alert alert-info">No opportunities found.</div></div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>