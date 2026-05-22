<?php
$pageTitle = 'Applicants';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();
requireRole('employer');

$userId = $_SESSION['user_id'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['new_status'])) {
    $appId = intval($_POST['app_id']);
    $newStatus = $_POST['new_status'];
    if (in_array($newStatus, ['pending','reviewed','accepted','rejected'])) {
        // Verify ownership
        $check = $conn->query("SELECT a.id FROM applications a JOIN jobs j ON a.job_id=j.id WHERE a.id=$appId AND j.employer_id=$userId");
        if ($check->num_rows > 0) {
            $stmt = $conn->prepare("UPDATE applications SET status=? WHERE id=?");
            $stmt->bind_param("si", $newStatus, $appId);
            $stmt->execute();
            $stmt->close();
            setFlash('success', 'Application status updated.');
        }
    }
    redirect('applicants.php' . (isset($_POST['job_id']) ? '?job_id=' . intval($_POST['job_id']) : ''));
}

$jobId = intval($_GET['job_id'] ?? 0);

// Get employer's jobs for dropdown
$empJobs = $conn->query("SELECT id, title, company FROM jobs WHERE employer_id=$userId ORDER BY created_at DESC");

// Fetch applicants
if ($jobId) {
    // Verify job belongs to employer
    $jobCheck = $conn->query("SELECT * FROM jobs WHERE id=$jobId AND employer_id=$userId")->fetch_assoc();
    if (!$jobCheck) { setFlash('error', 'Job not found.'); redirect('applicants.php'); }

    $apps = $conn->query("SELECT a.*, u.name, u.email, p.phone, p.skills FROM applications a JOIN users u ON a.seeker_id=u.id LEFT JOIN profiles p ON p.user_id=u.id WHERE a.job_id=$jobId ORDER BY a.applied_at DESC");
} else {
    $apps = $conn->query("SELECT a.*, u.name, u.email, p.phone, p.skills, j.title as job_title FROM applications a JOIN users u ON a.seeker_id=u.id JOIN jobs j ON a.job_id=j.id LEFT JOIN profiles p ON p.user_id=u.id WHERE j.employer_id=$userId ORDER BY a.applied_at DESC");
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top:20px; padding-bottom:40px;">
    <div class="flex-between mb-3">
        <div>
            <h2><?php echo $jobId && isset($jobCheck) ? sanitize($jobCheck['title']) . ' — Applicants' : 'All Applicants'; ?></h2>
            <p style="color:var(--text-muted);"><?php echo $apps->num_rows; ?> application(s)</p>
        </div>
        <form method="GET" style="display:flex; gap:8px;">
            <select name="job_id" class="form-control" style="max-width:250px;" onchange="this.form.submit()">
                <option value="">All Jobs</option>
                <?php while ($j = $empJobs->fetch_assoc()): ?>
                    <option value="<?php echo $j['id']; ?>" <?php echo $jobId == $j['id'] ? 'selected' : ''; ?>><?php echo sanitize($j['title']); ?></option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>

    <?php if ($apps->num_rows > 0): ?>
        <div class="card">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <?php if (!$jobId): ?><th>Job</th><?php endif; ?>
                            <th>Contact</th>
                            <th>Skills</th>
                            <th>Resume</th>
                            <th>Applied</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($app = $apps->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?php echo sanitize($app['name']); ?></strong><br>
                                <small style="color:var(--text-muted);"><?php echo sanitize($app['email']); ?></small>
                            </td>
                            <?php if (!$jobId): ?><td><?php echo sanitize($app['job_title']); ?></td><?php endif; ?>
                            <td><?php echo sanitize($app['phone'] ?? 'N/A'); ?></td>
                            <td><small><?php echo sanitize(substr($app['skills'] ?? 'N/A', 0, 50)); ?></small></td>
                            <td>
                                <?php if ($app['resume_path']): ?>
                                    <a href="../<?php echo sanitize($app['resume_path']); ?>" target="_blank" class="btn btn-sm btn-secondary"><i class="fas fa-download"></i></a>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);">—</span>
                                <?php endif; ?>
                            </td>
                            <td><small><?php echo timeAgo($app['applied_at']); ?></small></td>
                            <td><span class="badge <?php echo statusBadge($app['status']); ?>"><?php echo $app['status']; ?></span></td>
                            <td>
                                <form method="POST" style="display:flex; gap:4px;">
                                    <input type="hidden" name="app_id" value="<?php echo $app['id']; ?>">
                                    <input type="hidden" name="job_id" value="<?php echo $jobId; ?>">
                                    <select name="new_status" class="form-control" style="padding:4px 8px; font-size:0.8rem; min-width:100px;">
                                        <?php foreach(['pending','reviewed','accepted','rejected'] as $s): ?>
                                            <option value="<?php echo $s; ?>" <?php echo $app['status'] === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-check"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (isset($app) && $app['cover_letter']): ?>
        <?php
        // Reset pointer to show cover letters
        $apps->data_seek(0);
        ?>
        <h3 class="mt-3 mb-2">Cover Letters</h3>
        <?php
        $apps2 = $conn->query($jobId
            ? "SELECT a.*, u.name FROM applications a JOIN users u ON a.seeker_id=u.id WHERE a.job_id=$jobId AND a.cover_letter IS NOT NULL AND a.cover_letter != '' ORDER BY a.applied_at DESC"
            : "SELECT a.*, u.name FROM applications a JOIN users u ON a.seeker_id=u.id JOIN jobs j ON a.job_id=j.id WHERE j.employer_id=$userId AND a.cover_letter IS NOT NULL AND a.cover_letter != '' ORDER BY a.applied_at DESC"
        );
        while ($cl = $apps2->fetch_assoc()): ?>
            <div class="card mb-2" style="padding:16px;">
                <strong><?php echo sanitize($cl['name']); ?></strong>
                <p style="color:var(--text-secondary); margin-top:8px; white-space:pre-line;"><?php echo sanitize($cl['cover_letter']); ?></p>
            </div>
        <?php endwhile; ?>
        <?php endif; ?>

    <?php else: ?>
        <div class="card">
            <div class="empty-state">
                <i class="fas fa-users"></i>
                <h3>No applicants yet</h3>
                <p>Applications will appear here when seekers apply to your jobs.</p>
                <a href="post-job.php" class="btn btn-primary"><i class="fas fa-plus"></i> Post a Job</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
