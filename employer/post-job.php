<?php
$pageTitle = 'Post a Job';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();
requireRole('employer');

$userId = $_SESSION['user_id'];
$editJob = null;

// Load job for editing
if (isset($_GET['id'])) {
    $editId = intval($_GET['id']);
    $editJob = $conn->query("SELECT * FROM jobs WHERE id=$editId AND employer_id=$userId")->fetch_assoc();
}

// Handle close job
if (isset($_GET['close'])) {
    $closeId = intval($_GET['close']);
    $conn->query("UPDATE jobs SET status='closed' WHERE id=$closeId AND employer_id=$userId");
    setFlash('success', 'Job closed successfully.');
    redirect('post-job.php');
}

// Handle reopen job
if (isset($_GET['reopen'])) {
    $reopenId = intval($_GET['reopen']);
    $conn->query("UPDATE jobs SET status='open' WHERE id=$reopenId AND employer_id=$userId");
    setFlash('success', 'Job reopened.');
    redirect('post-job.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $company     = trim($_POST['company'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $type        = $_POST['type'] ?? 'full-time';
    $salary      = trim($_POST['salary'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $requirements= trim($_POST['requirements'] ?? '');
    $editId      = intval($_POST['edit_id'] ?? 0);

    if (empty($title) || empty($company) || empty($location) || empty($description)) {
        setFlash('error', 'Please fill in all required fields.');
        redirect('post-job.php' . ($editId ? "?id=$editId" : ''));
    }

    if ($editId) {
        $stmt = $conn->prepare("UPDATE jobs SET title=?, company=?, location=?, type=?, salary=?, description=?, requirements=? WHERE id=? AND employer_id=?");
        $stmt->bind_param("sssssssii", $title, $company, $location, $type, $salary, $description, $requirements, $editId, $userId);
        $msg = 'Job updated successfully!';
    } else {
        $stmt = $conn->prepare("INSERT INTO jobs (employer_id, title, company, location, type, salary, description, requirements) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->bind_param("isssssss", $userId, $title, $company, $location, $type, $salary, $description, $requirements);
        $msg = 'Job posted successfully!';
    }

    if ($stmt->execute()) { setFlash('success', $msg); }
    else { setFlash('error', 'Failed to save job.'); }
    $stmt->close();
    redirect('post-job.php');
}

// Fetch employer's jobs
$myJobs = $conn->query("SELECT j.*, (SELECT COUNT(*) FROM applications WHERE job_id=j.id) as app_count FROM jobs j WHERE j.employer_id=$userId ORDER BY j.created_at DESC");

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top:20px; padding-bottom:40px;">
    <div class="grid-2">
        <!-- Post/Edit Form -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-<?php echo $editJob ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editJob ? 'Edit Job' : 'Post New Job'; ?></h3>
            </div>
            <form method="POST">
                <?php if ($editJob): ?>
                    <input type="hidden" name="edit_id" value="<?php echo $editJob['id']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label for="title">Job Title *</label>
                    <input type="text" name="title" id="title" class="form-control" placeholder="e.g. Senior PHP Developer" value="<?php echo sanitize($editJob['title'] ?? ''); ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="company">Company *</label>
                        <input type="text" name="company" id="company" class="form-control" placeholder="Company name" value="<?php echo sanitize($editJob['company'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="location">Location *</label>
                        <input type="text" name="location" id="location" class="form-control" placeholder="e.g. Kathmandu" value="<?php echo sanitize($editJob['location'] ?? ''); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="type">Job Type</label>
                        <select name="type" id="type" class="form-control">
                            <?php foreach(['full-time','part-time','remote','internship'] as $t): ?>
                                <option value="<?php echo $t; ?>" <?php echo (($editJob['type'] ?? '') === $t) ? 'selected' : ''; ?>><?php echo ucfirst($t); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="salary">Salary Range</label>
                        <input type="text" name="salary" id="salary" class="form-control" placeholder="e.g. Rs 50,000 - 80,000" value="<?php echo sanitize($editJob['salary'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label for="description">Job Description *</label>
                    <textarea name="description" id="description" class="form-control" rows="5" required placeholder="Describe the role, responsibilities..."><?php echo sanitize($editJob['description'] ?? ''); ?></textarea>
                </div>
                <div class="form-group">
                    <label for="requirements">Requirements</label>
                    <textarea name="requirements" id="requirements" class="form-control" rows="4" placeholder="Skills, qualifications, experience..."><?php echo sanitize($editJob['requirements'] ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"></i> <?php echo $editJob ? 'Update Job' : 'Post Job'; ?></button>
                <?php if ($editJob): ?>
                    <a href="post-job.php" class="btn btn-secondary btn-block mt-2">Cancel Edit</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- My Jobs List -->
        <div>
            <div class="card">
                <div class="card-header"><h3><i class="fas fa-list"></i> Your Jobs (<?php echo $myJobs->num_rows; ?>)</h3></div>
                <?php if ($myJobs->num_rows > 0): ?>
                    <?php while ($job = $myJobs->fetch_assoc()): ?>
                    <div class="applicant-card" style="padding:12px 0; border-bottom:1px solid var(--border);">
                        <div class="applicant-info">
                            <h4><?php echo sanitize($job['title']); ?></h4>
                            <p><?php echo sanitize($job['company']); ?> · <?php echo $job['app_count']; ?> applicant(s) · <?php echo timeAgo($job['created_at']); ?></p>
                        </div>
                        <div style="display:flex; flex-direction:column; gap:4px; align-items:flex-end;">
                            <span class="badge <?php echo statusBadge($job['status']); ?>"><?php echo $job['status']; ?></span>
                            <div style="display:flex; gap:4px; margin-top:4px;">
                                <a href="post-job.php?id=<?php echo $job['id']; ?>" class="btn btn-sm btn-secondary" title="Edit"><i class="fas fa-edit"></i></a>
                                <a href="applicants.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-primary" title="View Applicants"><i class="fas fa-users"></i></a>
                                <?php if ($job['status'] === 'open'): ?>
                                    <a href="post-job.php?close=<?php echo $job['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Close this job?"><i class="fas fa-times"></i></a>
                                <?php else: ?>
                                    <a href="post-job.php?reopen=<?php echo $job['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-redo"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-briefcase"></i>
                        <h3>No jobs posted yet</h3>
                        <p>Use the form to post your first job!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
