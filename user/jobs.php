<?php
$pageTitle = 'Browse Jobs';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

// Search & Filters
$search   = trim($_GET['search'] ?? '');
$typeFilter = trim($_GET['type'] ?? '');
$locFilter  = trim($_GET['location'] ?? '');
$page     = max(1, intval($_GET['page'] ?? 1));
$perPage  = 9;
$offset   = ($page - 1) * $perPage;

// Build query
$where = ["j.status = 'open'"];
$params = [];
$types = '';

if ($search) {
    $where[] = "(j.title LIKE ? OR j.company LIKE ? OR j.description LIKE ?)";
    $s = "%$search%";
    $params[] = &$s; $params[] = &$s; $params[] = &$s;
    $types .= 'sss';
}
if ($typeFilter) {
    $where[] = "j.type = ?";
    $params[] = &$typeFilter;
    $types .= 's';
}
if ($locFilter) {
    $where[] = "j.location LIKE ?";
    $l = "%$locFilter%";
    $params[] = &$l;
    $types .= 's';
}

$whereSQL = implode(' AND ', $where);

// Count total
$countSQL = "SELECT COUNT(*) as total FROM jobs j WHERE $whereSQL";
$countStmt = $conn->prepare($countSQL);
if ($types) {
    $bindParams = [$types];
    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }
    call_user_func_array([$countStmt, 'bind_param'], $bindParams);
}
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($total / $perPage);
$countStmt->close();

// Fetch jobs
$sql = "SELECT j.* FROM jobs j WHERE $whereSQL ORDER BY j.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($sql);
if ($types) {
    $bindParams = [$types];
    foreach ($params as $key => $value) {
        $bindParams[] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindParams);
}
$stmt->execute();
$jobs = $stmt->get_result();
$stmt->close();

// View single job
$viewJob = null;
if (isset($_GET['view'])) {
    $viewId = intval($_GET['view']);
    $viewJob = $conn->query("SELECT * FROM jobs WHERE id=$viewId")->fetch_assoc();
}

// Get unique locations for filter
$locations = $conn->query("SELECT DISTINCT location FROM jobs WHERE status='open' ORDER BY location");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top:20px; padding-bottom:40px;">

<?php if ($viewJob): ?>
    <!-- Single Job View -->
    <a href="jobs.php" class="btn btn-sm btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Jobs</a>
    <div class="card" style="max-width:800px;">
        <div class="flex-between mb-2">
            <div>
                <h2 style="font-size:1.5rem;"><?php echo sanitize($viewJob['title']); ?></h2>
                <p class="job-company" style="font-size:1rem;"><?php echo sanitize($viewJob['company']); ?></p>
            </div>
            <span class="badge <?php echo jobTypeBadge($viewJob['type']); ?>"><?php echo sanitize($viewJob['type']); ?></span>
        </div>
        <div class="job-meta mb-3">
            <span><i class="fas fa-map-marker-alt"></i> <?php echo sanitize($viewJob['location']); ?></span>
            <span><i class="fas fa-money-bill-wave"></i> <?php echo formatSalary($viewJob['salary']); ?></span>
            <span><i class="fas fa-clock"></i> Posted <?php echo timeAgo($viewJob['created_at']); ?></span>
        </div>
        <h4 style="margin-bottom:8px;">Description</h4>
        <p style="color:var(--text-secondary); margin-bottom:20px; white-space:pre-line;"><?php echo sanitize($viewJob['description']); ?></p>
        <?php if ($viewJob['requirements']): ?>
            <h4 style="margin-bottom:8px;">Requirements</h4>
            <p style="color:var(--text-secondary); margin-bottom:20px; white-space:pre-line;"><?php echo sanitize($viewJob['requirements']); ?></p>
        <?php endif; ?>
        <?php if (isLoggedIn() && hasRole('seeker')): ?>
            <a href="apply.php?job_id=<?php echo $viewJob['id']; ?>" class="btn btn-primary btn-lg"><i class="fas fa-paper-plane"></i> Apply Now</a>
        <?php elseif (!isLoggedIn()): ?>
            <a href="../login.php" class="btn btn-primary btn-lg"><i class="fas fa-sign-in-alt"></i> Login to Apply</a>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="section-header" style="text-align:left;">
        <h2>Browse Jobs</h2>
        <p>Found <?php echo $total; ?> open position<?php echo $total !== 1 ? 's' : ''; ?></p>
    </div>

    <!-- Filters -->
    <form class="filters-bar" method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search keyword..." value="<?php echo sanitize($search); ?>">
        <select name="type" class="form-control">
            <option value="">All Types</option>
            <?php foreach(['full-time','part-time','remote','internship'] as $t): ?>
                <option value="<?php echo $t; ?>" <?php echo $typeFilter === $t ? 'selected' : ''; ?>><?php echo ucfirst($t); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="location" class="form-control">
            <option value="">All Locations</option>
            <?php while ($loc = $locations->fetch_assoc()): ?>
                <option value="<?php echo sanitize($loc['location']); ?>" <?php echo $locFilter === $loc['location'] ? 'selected' : ''; ?>><?php echo sanitize($loc['location']); ?></option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
        <a href="jobs.php" class="btn btn-secondary">Clear</a>
    </form>

    <!-- Jobs Grid -->
    <div class="jobs-grid">
        <?php if ($jobs->num_rows > 0): ?>
            <?php while ($job = $jobs->fetch_assoc()): ?>
            <div class="card job-card">
                <div class="job-card-header">
                    <div>
                        <h3><?php echo sanitize($job['title']); ?></h3>
                        <div class="job-company"><?php echo sanitize($job['company']); ?></div>
                    </div>
                    <span class="badge <?php echo jobTypeBadge($job['type']); ?>"><?php echo sanitize($job['type']); ?></span>
                </div>
                <div class="job-meta">
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo sanitize($job['location']); ?></span>
                    <span><i class="fas fa-money-bill-wave"></i> <?php echo formatSalary($job['salary']); ?></span>
                    <span><i class="fas fa-clock"></i> <?php echo timeAgo($job['created_at']); ?></span>
                </div>
                <div class="job-desc"><?php echo sanitize(substr($job['description'], 0, 150)); ?></div>
                <div class="job-card-footer">
                    <a href="jobs.php?view=<?php echo $job['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                    <?php if (isLoggedIn() && hasRole('seeker')): ?>
                        <a href="apply.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline">Apply</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state" style="grid-column:1/-1;">
                <i class="fas fa-search"></i>
                <h3>No jobs found</h3>
                <p>Try adjusting your search filters.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php $qs = http_build_query(array_merge($_GET, ['page' => $i])); ?>
            <?php if ($i === $page): ?>
                <span class="active"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="?<?php echo $qs; ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
