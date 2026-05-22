<?php
$pageTitle = 'Apply for Job';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();
requireRole('seeker');

$userId = $_SESSION['user_id'];
$jobId  = intval($_GET['job_id'] ?? 0);

if (!$jobId) { setFlash('error', 'Invalid job.'); redirect('jobs.php'); }

// Get job details
$job = $conn->query("SELECT * FROM jobs WHERE id=$jobId AND status='open'")->fetch_assoc();
if (!$job) { setFlash('error', 'Job not found or closed.'); redirect('jobs.php'); }

// Check duplicate
$dup = $conn->query("SELECT id FROM applications WHERE job_id=$jobId AND seeker_id=$userId");
if ($dup->num_rows > 0) { setFlash('error', 'You have already applied for this job.'); redirect('jobs.php?view=' . $jobId); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $coverLetter = trim($_POST['cover_letter'] ?? '');
    $resumePath  = null;

    // Handle resume upload
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['resume'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') { setFlash('error', 'Only PDF files allowed.'); redirect("apply.php?job_id=$jobId"); }
        if ($file['size'] > 2 * 1024 * 1024) { setFlash('error', 'Max file size is 2MB.'); redirect("apply.php?job_id=$jobId"); }
        $filename = uniqid('resume_') . '.pdf';
        $uploadDir = __DIR__ . '/../uploads/resumes/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        move_uploaded_file($file['tmp_name'], $uploadDir . $filename);
        $resumePath = 'uploads/resumes/' . $filename;
    } else {
        // Use profile resume if available
        $prof = $conn->query("SELECT resume_path FROM profiles WHERE user_id=$userId")->fetch_assoc();
        if ($prof && !empty($prof['resume_path'])) $resumePath = $prof['resume_path'];
    }

    $stmt = $conn->prepare("INSERT INTO applications (job_id, seeker_id, resume_path, cover_letter) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $jobId, $userId, $resumePath, $coverLetter);

    if ($stmt->execute()) {
        setFlash('success', 'Application submitted successfully!');
        redirect('jobs.php?view=' . $jobId);
    } else {
        setFlash('error', 'Failed to submit application.');
        redirect("apply.php?job_id=$jobId");
    }
    $stmt->close();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top:20px; padding-bottom:40px;">
    <a href="jobs.php?view=<?php echo $jobId; ?>" class="btn btn-sm btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Job</a>

    <div class="card form-card wide" style="margin:0 auto;">
        <div class="card-header">
            <h3><i class="fas fa-paper-plane"></i> Apply for: <?php echo sanitize($job['title']); ?></h3>
            <p style="color:var(--text-muted); margin-top:4px;"><?php echo sanitize($job['company']); ?> · <?php echo sanitize($job['location']); ?></p>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label for="resume">Upload Resume (PDF, max 2MB)</label>
                <input type="file" name="resume" id="resume" class="form-control" accept=".pdf">
                <?php
                $prof = $conn->query("SELECT resume_path FROM profiles WHERE user_id=$userId")->fetch_assoc();
                if ($prof && !empty($prof['resume_path'])): ?>
                    <small style="color:var(--accent-3); margin-top:4px; display:block;"><i class="fas fa-info-circle"></i> Your profile resume will be used if you don't upload one here.</small>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="cover_letter">Cover Letter</label>
                <textarea name="cover_letter" id="cover_letter" class="form-control" rows="6" placeholder="Tell the employer why you're a great fit for this role..."></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg"><i class="fas fa-paper-plane"></i> Submit Application</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
