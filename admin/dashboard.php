<?php
$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();
requireRole('admin');

// Handle delete user
if (isset($_GET['delete_user'])) {
    $delId = intval($_GET['delete_user']);
    if ($delId !== $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id=$delId");
        setFlash('success', 'User deleted.');
    }
    redirect('dashboard.php');
}

// Handle delete job
if (isset($_GET['delete_job'])) {
    $delId = intval($_GET['delete_job']);
    $conn->query("DELETE FROM jobs WHERE id=$delId");
    setFlash('success', 'Job deleted.');
    redirect('dashboard.php');
}

// Handle close job
if (isset($_GET['close_job'])) {
    $closeId = intval($_GET['close_job']);
    $conn->query("UPDATE jobs SET status='closed' WHERE id=$closeId");
    setFlash('success', 'Job closed.');
    redirect('dashboard.php');
}

// Stats
$totalUsers = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$totalJobs  = $conn->query("SELECT COUNT(*) as c FROM jobs")->fetch_assoc()['c'];
$totalApps  = $conn->query("SELECT COUNT(*) as c FROM applications")->fetch_assoc()['c'];
$totalSeekers = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='seeker'")->fetch_assoc()['c'];
$totalEmployers = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='employer'")->fetch_assoc()['c'];

// Tab
$tab = $_GET['tab'] ?? 'overview';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top:20px; padding-bottom:40px;">
    <div class="dashboard-header">
        <h1><i class="fas fa-shield-alt"></i> Admin Dashboard</h1>
        <p>Manage users, jobs, and monitor platform activity</p>
    </div>

    <!-- Stats -->
    <div class="dashboard-stats">
        <div class="dash-stat-card">
            <div class="dash-stat-icon purple"><i class="fas fa-users"></i></div>
            <div class="dash-stat-info"><h3><?php echo $totalUsers; ?></h3><p>Total Users</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon green"><i class="fas fa-briefcase"></i></div>
            <div class="dash-stat-info"><h3><?php echo $totalJobs; ?></h3><p>Total Jobs</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon cyan"><i class="fas fa-file-alt"></i></div>
            <div class="dash-stat-info"><h3><?php echo $totalApps; ?></h3><p>Applications</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon orange"><i class="fas fa-building"></i></div>
            <div class="dash-stat-info"><h3><?php echo $totalEmployers; ?></h3><p>Employers</p></div>
        </div>
    </div>

    <!-- Tabs -->
    <div style="display:flex; gap:8px; margin-bottom:20px;">
        <a href="?tab=overview" class="btn <?php echo $tab === 'overview' ? 'btn-primary' : 'btn-secondary'; ?>">Overview</a>
        <a href="?tab=users" class="btn <?php echo $tab === 'users' ? 'btn-primary' : 'btn-secondary'; ?>">Users</a>
        <a href="?tab=jobs" class="btn <?php echo $tab === 'jobs' ? 'btn-primary' : 'btn-secondary'; ?>">Jobs</a>
    </div>

    <?php if ($tab === 'overview'): ?>
    <!-- Recent Activity -->
    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3>Recent Users</h3></div>
            <?php $recentUsers = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
            while ($u = $recentUsers->fetch_assoc()): ?>
                <div class="applicant-card">
                    <div class="applicant-info">
                        <h4><?php echo sanitize($u['name']); ?></h4>
                        <p><?php echo sanitize($u['email']); ?> · <?php echo timeAgo($u['created_at']); ?></p>
                    </div>
                    <span class="badge <?php echo $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'employer' ? 'badge-info' : 'badge-success'); ?>"><?php echo $u['role']; ?></span>
                </div>
            <?php endwhile; ?>
        </div>
        <div class="card">
            <div class="card-header"><h3>Recent Applications</h3></div>
            <?php $recentApps = $conn->query("SELECT a.*, u.name, j.title FROM applications a JOIN users u ON a.seeker_id=u.id JOIN jobs j ON a.job_id=j.id ORDER BY a.applied_at DESC LIMIT 5");
            if ($recentApps->num_rows > 0):
                while ($a = $recentApps->fetch_assoc()): ?>
                <div class="applicant-card">
                    <div class="applicant-info">
                        <h4><?php echo sanitize($a['name']); ?></h4>
                        <p>Applied for <?php echo sanitize($a['title']); ?> · <?php echo timeAgo($a['applied_at']); ?></p>
                    </div>
                    <span class="badge <?php echo statusBadge($a['status']); ?>"><?php echo $a['status']; ?></span>
                </div>
            <?php endwhile; else: ?>
                <p style="color:var(--text-muted);">No applications yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php elseif ($tab === 'users'): ?>
    <div class="card">
        <div class="card-header"><h3>All Users (<?php echo $totalUsers; ?>)</h3></div>
        <div class="table-container">
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
                while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo sanitize($u['name']); ?></strong></td>
                        <td><?php echo sanitize($u['email']); ?></td>
                        <td><span class="badge <?php echo $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'employer' ? 'badge-info' : 'badge-success'); ?>"><?php echo $u['role']; ?></span></td>
                        <td><?php echo timeAgo($u['created_at']); ?></td>
                        <td>
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                <a href="?tab=users&delete_user=<?php echo $u['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Delete this user? This cannot be undone."><i class="fas fa-trash"></i></a>
                            <?php else: ?>
                                <span class="badge badge-secondary">You</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php elseif ($tab === 'jobs'): ?>
    <div class="card">
        <div class="card-header"><h3>All Jobs (<?php echo $totalJobs; ?>)</h3></div>
        <div class="table-container">
            <table>
                <thead><tr><th>Title</th><th>Company</th><th>Type</th><th>Status</th><th>Apps</th><th>Posted</th><th>Actions</th></tr></thead>
                <tbody>
                <?php $jobs = $conn->query("SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id=j.id) as app_count FROM jobs j ORDER BY j.created_at DESC");
                while ($j = $jobs->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo sanitize($j['title']); ?></strong></td>
                        <td><?php echo sanitize($j['company']); ?></td>
                        <td><span class="badge <?php echo jobTypeBadge($j['type']); ?>"><?php echo $j['type']; ?></span></td>
                        <td><span class="badge <?php echo statusBadge($j['status']); ?>"><?php echo $j['status']; ?></span></td>
                        <td><?php echo $j['app_count']; ?></td>
                        <td><?php echo timeAgo($j['created_at']); ?></td>
                        <td class="actions">
                            <?php if ($j['status'] === 'open'): ?>
                                <a href="?tab=jobs&close_job=<?php echo $j['id']; ?>" class="btn btn-sm btn-secondary" title="Close"><i class="fas fa-times"></i></a>
                            <?php endif; ?>
                            <a href="?tab=jobs&delete_job=<?php echo $j['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Delete this job?"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
