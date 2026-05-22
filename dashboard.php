<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';
requireLogin();

$userId = $_SESSION['user_id'];
$role   = $_SESSION['user_role'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1>Welcome, <?php echo sanitize($_SESSION['user_name']); ?> 👋</h1>
        <p>Your <?php echo ucfirst($role); ?> Dashboard</p>
    </div>

    <?php if ($role === 'seeker'): ?>
    <?php
        $appCount = $conn->query("SELECT COUNT(*) as c FROM applications WHERE seeker_id=$userId")->fetch_assoc()['c'];
        $accepted = $conn->query("SELECT COUNT(*) as c FROM applications WHERE seeker_id=$userId AND status='accepted'")->fetch_assoc()['c'];
        $pending  = $conn->query("SELECT COUNT(*) as c FROM applications WHERE seeker_id=$userId AND status='pending'")->fetch_assoc()['c'];
        $profile  = $conn->query("SELECT * FROM profiles WHERE user_id=$userId")->fetch_assoc();
        $fields   = ['phone','bio','skills','experience','education','resume_path'];
        $filled   = 0;
        if ($profile) { foreach ($fields as $f) { if (!empty($profile[$f])) $filled++; } }
        $completion = round(($filled / count($fields)) * 100);
    ?>
    <div class="dashboard-stats">
        <div class="dash-stat-card">
            <div class="dash-stat-icon purple"><i class="fas fa-paper-plane"></i></div>
            <div class="dash-stat-info"><h3><?php echo $appCount; ?></h3><p>Applications Sent</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="dash-stat-info"><h3><?php echo $accepted; ?></h3><p>Accepted</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon orange"><i class="fas fa-clock"></i></div>
            <div class="dash-stat-info"><h3><?php echo $pending; ?></h3><p>Pending</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon cyan"><i class="fas fa-user-check"></i></div>
            <div class="dash-stat-info"><h3><?php echo $completion; ?>%</h3><p>Profile Complete</p></div>
        </div>
    </div>

    <?php if ($completion < 100): ?>
    <div class="card mb-3">
        <h3><i class="fas fa-exclamation-triangle" style="color:#f39c12;"></i> Complete Your Profile</h3>
        <p style="color:var(--text-secondary); margin:8px 0 12px;">A complete profile increases your chances of getting hired.</p>
        <div class="progress-bar"><div class="progress-fill" style="width:<?php echo $completion; ?>%"></div></div>
        <a href="user/profile.php" class="btn btn-sm btn-primary mt-2"><i class="fas fa-edit"></i> Edit Profile</a>
    </div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3>Recent Applications</h3></div>
            <?php
            $recent = $conn->query("SELECT a.*, j.title, j.company FROM applications a JOIN jobs j ON a.job_id=j.id WHERE a.seeker_id=$userId ORDER BY a.applied_at DESC LIMIT 5");
            if ($recent->num_rows > 0):
                while ($app = $recent->fetch_assoc()): ?>
                <div class="applicant-card">
                    <div class="applicant-info">
                        <h4><?php echo sanitize($app['title']); ?></h4>
                        <p><?php echo sanitize($app['company']); ?> · <?php echo timeAgo($app['applied_at']); ?></p>
                    </div>
                    <span class="badge <?php echo statusBadge($app['status']); ?>"><?php echo $app['status']; ?></span>
                </div>
            <?php endwhile; else: ?>
                <p style="color:var(--text-muted);">No applications yet. <a href="user/jobs.php">Browse jobs</a></p>
            <?php endif; ?>
        </div>
        <div class="card">
            <div class="card-header"><h3>Quick Actions</h3></div>
            <a href="user/jobs.php" class="btn btn-primary btn-block mb-2"><i class="fas fa-search"></i> Browse Jobs</a>
            <a href="user/profile.php" class="btn btn-secondary btn-block"><i class="fas fa-user-edit"></i> Edit Profile</a>
        </div>
    </div>

    <?php elseif ($role === 'employer'): ?>
    <?php
        $jobCount = $conn->query("SELECT COUNT(*) as c FROM jobs WHERE employer_id=$userId")->fetch_assoc()['c'];
        $openJobs = $conn->query("SELECT COUNT(*) as c FROM jobs WHERE employer_id=$userId AND status='open'")->fetch_assoc()['c'];
        $totalApps = $conn->query("SELECT COUNT(*) as c FROM applications a JOIN jobs j ON a.job_id=j.id WHERE j.employer_id=$userId")->fetch_assoc()['c'];
        $newApps = $conn->query("SELECT COUNT(*) as c FROM applications a JOIN jobs j ON a.job_id=j.id WHERE j.employer_id=$userId AND a.status='pending'")->fetch_assoc()['c'];
    ?>
    <div class="dashboard-stats">
        <div class="dash-stat-card">
            <div class="dash-stat-icon purple"><i class="fas fa-briefcase"></i></div>
            <div class="dash-stat-info"><h3><?php echo $jobCount; ?></h3><p>Total Jobs Posted</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon green"><i class="fas fa-door-open"></i></div>
            <div class="dash-stat-info"><h3><?php echo $openJobs; ?></h3><p>Open Positions</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon cyan"><i class="fas fa-users"></i></div>
            <div class="dash-stat-info"><h3><?php echo $totalApps; ?></h3><p>Total Applicants</p></div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon orange"><i class="fas fa-bell"></i></div>
            <div class="dash-stat-info"><h3><?php echo $newApps; ?></h3><p>New Applications</p></div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header"><h3>Your Recent Jobs</h3></div>
            <?php
            $myJobs = $conn->query("SELECT * FROM jobs WHERE employer_id=$userId ORDER BY created_at DESC LIMIT 5");
            if ($myJobs->num_rows > 0):
                while ($job = $myJobs->fetch_assoc()): ?>
                <div class="applicant-card">
                    <div class="applicant-info">
                        <h4><?php echo sanitize($job['title']); ?></h4>
                        <p><?php echo sanitize($job['company']); ?> · <?php echo timeAgo($job['created_at']); ?></p>
                    </div>
                    <span class="badge <?php echo statusBadge($job['status']); ?>"><?php echo $job['status']; ?></span>
                </div>
            <?php endwhile; else: ?>
                <p style="color:var(--text-muted);">No jobs posted yet.</p>
            <?php endif; ?>
        </div>
        <div class="card">
            <div class="card-header"><h3>Quick Actions</h3></div>
            <a href="employer/post-job.php" class="btn btn-primary btn-block mb-2"><i class="fas fa-plus"></i> Post New Job</a>
            <a href="employer/applicants.php" class="btn btn-secondary btn-block"><i class="fas fa-users"></i> View Applicants</a>
        </div>
    </div>

    <?php elseif ($role === 'admin'): ?>
        <!-- Admin gets redirected to admin dashboard -->
        <?php redirect('admin/dashboard.php'); ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
