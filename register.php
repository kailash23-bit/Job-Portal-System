<?php
$pageTitle = 'Register';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

// Redirect if already logged in
if (isLoggedIn()) redirect('dashboard.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? 'seeker';

    // Validate
    if (empty($name))     $errors[] = 'Name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';
    if (!in_array($role, ['seeker', 'employer'])) $errors[] = 'Invalid role selected.';

    // Check duplicate email
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'An account with this email already exists.';
        }
        $stmt->close();
    }

    // Create user
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

        if ($stmt->execute()) {
            // Create empty profile
            $userId = $stmt->insert_id;
            $pStmt = $conn->prepare("INSERT INTO profiles (user_id) VALUES (?)");
            $pStmt->bind_param("i", $userId);
            $pStmt->execute();
            $pStmt->close();

            setFlash('success', 'Account created successfully! Please log in.');
            redirect('login.php');
        } else {
            $errors[] = 'Registration failed. Please try again.';
        }
        $stmt->close();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page">
    <div class="card auth-card">
        <h2>Create Account</h2>
        <p class="auth-subtitle">Join JobPulse and start your journey</p>

        <?php if (!empty($errors)): ?>
            <div class="flash-message flash-error" style="position:relative; top:0; margin-bottom:16px;">
                <div><?php foreach ($errors as $e) echo '<div><i class="fas fa-exclamation-circle"></i> ' . sanitize($e) . '</div>'; ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" name="name" id="name" class="form-control" placeholder="John Doe" value="<?php echo sanitize($name ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="you@example.com" value="<?php echo sanitize($email ?? ''); ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required>
                </div>
            </div>
            <label style="display:block; margin-bottom:8px; font-weight:500; color:var(--text-secondary);">I am a...</label>
            <div class="role-selector">
                <div class="role-option">
                    <input type="radio" name="role" id="roleSeeker" value="seeker" <?php echo (($role ?? 'seeker') === 'seeker') ? 'checked' : ''; ?>>
                    <label for="roleSeeker"><i class="fas fa-user-tie"></i><span>Job Seeker</span></label>
                </div>
                <div class="role-option">
                    <input type="radio" name="role" id="roleEmployer" value="employer" <?php echo (($role ?? '') === 'employer') ? 'checked' : ''; ?>>
                    <label for="roleEmployer"><i class="fas fa-building"></i><span>Employer</span></label>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
        </form>
        <p class="auth-footer">Already have an account? <a href="login.php">Log in</a></p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
