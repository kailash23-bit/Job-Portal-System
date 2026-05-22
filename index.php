<?php
$pageTitle = 'Find Your Dream Job';
require_once __DIR__ . '/includes/header.php';

// Fetch stats
$jobCount = $conn->query("SELECT COUNT(*) as c FROM jobs WHERE status='open'")->fetch_assoc()['c'];
$companyCount = $conn->query("SELECT COUNT(DISTINCT company) as c FROM jobs")->fetch_assoc()['c'];
$seekerCount = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='seeker'")->fetch_assoc()['c'];

// Fetch latest jobs
$latestJobs = $conn->query("SELECT * FROM jobs WHERE status='open' ORDER BY created_at DESC LIMIT 6");
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content container">
        <h1>Find Your <span>Dream Job</span> Today</h1>
        <p>Connect with top employers and discover thousands of opportunities tailored to your skills and ambitions.</p>
        <form class="search-bar" action="user/jobs.php" method="GET">
            <input type="text" name="search" placeholder="Search jobs by title, company, or keyword..." id="heroSearch">
            <button type="submit"><i class="fas fa-search"></i> Search</button>
        </form>
    </div>
</section>

<!-- Stats Section -->
<section class="stats">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-briefcase"></i>
                <div class="stat-number"><?php echo $jobCount; ?></div>
                <div class="stat-label">Open Positions</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-building"></i>
                <div class="stat-number"><?php echo $companyCount; ?></div>
                <div class="stat-label">Companies</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <div class="stat-number"><?php echo $seekerCount; ?></div>
                <div class="stat-label">Job Seekers</div>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <div class="stat-number"><?php echo $conn->query("SELECT COUNT(*) as c FROM applications WHERE status='accepted'")->fetch_assoc()['c']; ?></div>
                <div class="stat-label">Hired</div>
            </div>
        </div>
    </div>
</section>

<!-- Latest Jobs -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Latest Job Openings</h2>
            <p>Explore the newest opportunities from top companies</p>
        </div>
        <div class="jobs-grid">
            <?php if ($latestJobs->num_rows > 0): ?>
                <?php while ($job = $latestJobs->fetch_assoc()): ?>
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
                        <a href="user/jobs.php?view=<?php echo $job['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                        <?php if (isLoggedIn() && hasRole('seeker')): ?>
                            <a href="user/apply.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline">Apply Now</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state" style="grid-column: 1/-1;">
                    <i class="fas fa-briefcase"></i>
                    <h3>No jobs posted yet</h3>
                    <p>Check back soon for new opportunities!</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-3">
            <a href="user/jobs.php" class="btn btn-lg btn-secondary"><i class="fas fa-th-list"></i> View All Jobs</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
