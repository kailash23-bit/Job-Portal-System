<?php
$pageTitle = 'My Profile';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();
requireRole('seeker');

$userId = $_SESSION['user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone      = trim($_POST['phone'] ?? '');
    $bio        = trim($_POST['bio'] ?? '');
    $skills     = trim($_POST['skills'] ?? '');
    $experience = trim($_POST['experience'] ?? '');
    $education  = trim($_POST['education'] ?? '');

    // Handle resume upload
    $resumePath = null;
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['resume'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            setFlash('error', 'Only PDF files are allowed.');
            redirect('profile.php');
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            setFlash('error', 'File size must be under 2MB.');
            redirect('profile.php');
        }
        $filename = uniqid('resume_') . '.pdf';
        $uploadDir = __DIR__ . '/../uploads/resumes/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        move_uploaded_file($file['tmp_name'], $uploadDir . $filename);
        $resumePath = 'uploads/resumes/' . $filename;
    }

    // Check if profile exists
    $check = $conn->query("SELECT id, resume_path FROM profiles WHERE user_id=$userId");
    if ($check->num_rows > 0) {
        $existing = $check->fetch_assoc();
        if (!$resumePath) $resumePath = $existing['resume_path'];
        $stmt = $conn->prepare("UPDATE profiles SET phone=?, bio=?, skills=?, experience=?, education=?, resume_path=? WHERE user_id=?");
        $stmt->bind_param("ssssssi", $phone, $bio, $skills, $experience, $education, $resumePath, $userId);
    } else {
        $stmt = $conn->prepare("INSERT INTO profiles (user_id, phone, bio, skills, experience, education, resume_path) VALUES (?,?,?,?,?,?,?)");
        $stmt->bind_param("issssss", $userId, $phone, $bio, $skills, $experience, $education, $resumePath);
    }
    $stmt->execute();
    $stmt->close();
    setFlash('success', 'Profile updated successfully!');
    redirect('profile.php');
}

// Fetch profile
$profile = $conn->query("SELECT * FROM profiles WHERE user_id=$userId")->fetch_assoc();
$user = $conn->query("SELECT * FROM users WHERE id=$userId")->fetch_assoc();

$fields = ['phone','bio','skills','experience','education','resume_path'];
$filled = 0;
if ($profile) { foreach ($fields as $f) { if (!empty($profile[$f])) $filled++; } }
$completion = round(($filled / count($fields)) * 100);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container" style="padding-top:20px; padding-bottom:40px;">
    <div class="profile-header">
        <div class="profile-avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
        <div>
            <h2><?php echo sanitize($user['name']); ?></h2>
            <p style="color:var(--text-muted);"><?php echo sanitize($user['email']); ?> · Joined <?php echo timeAgo($user['created_at']); ?></p>
            <div class="progress-bar" style="width:200px;"><div class="progress-fill" style="width:<?php echo $completion; ?>%"></div></div>
            <small style="color:var(--text-muted);">Profile <?php echo $completion; ?>% complete</small>
        </div>
    </div>

    <div class="card form-card wide" style="margin:0 auto;">
        <div class="card-header"><h3><i class="fas fa-user-edit"></i> Edit Profile</h3></div>
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="form-control" placeholder="+977-9800000000" value="<?php echo sanitize($profile['phone'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="resume">Resume (PDF, max 2MB)</label>
                    <input type="file" name="resume" id="resume" class="form-control" accept=".pdf">
                    <?php if (!empty($profile['resume_path'])): ?>
                        <small style="color:var(--accent-3);"><i class="fas fa-file-pdf"></i> Current: <a href="../<?php echo sanitize($profile['resume_path']); ?>" target="_blank">View Resume</a></small>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label for="bio">Bio / About Me</label>
                <textarea name="bio" id="bio" class="form-control" placeholder="Tell employers about yourself..."><?php echo sanitize($profile['bio'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label for="skills">Skills (comma separated)</label>
                <input type="text" name="skills" id="skills" class="form-control" placeholder="PHP, JavaScript, MySQL, Communication..." value="<?php echo sanitize($profile['skills'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="experience">Work Experience</label>
                <textarea name="experience" id="experience" class="form-control" placeholder="Describe your work experience..."><?php echo sanitize($profile['experience'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label for="education">Education</label>
                <textarea name="education" id="education" class="form-control" placeholder="Your educational background..."><?php echo sanitize($profile['education'] ?? ''); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save"></i> Save Profile</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
