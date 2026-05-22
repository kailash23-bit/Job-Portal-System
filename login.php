<?php
$pageTitle = 'Login';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/db.php';

if (isLoggedIn()) redirect('dashboard.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = 'Email and password are required.';
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email']= $user['email'];
                $_SESSION['user_role'] = $user['role'];
                setFlash('success', 'Welcome back, ' . $user['name'] . '!');
                redirect('dashboard.php');
            } else {
                $errors[] = 'Invalid email or password.';
            }
        } else {
            $errors[] = 'Invalid email or password.';
        }
        $stmt->close();
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page">
    <div class="card auth-card">
        <h2>Welcome Back</h2>
        <p class="auth-subtitle">Log in to your JobPulse account</p>

        <?php if (!empty($errors)): ?>
            <div class="flash-message flash-error" style="position:relative; top:0; margin-bottom:16px;">
                <div><?php foreach ($errors as $e) echo '<div><i class="fas fa-exclamation-circle"></i> ' . sanitize($e) . '</div>'; ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control" placeholder="you@example.com" value="<?php echo sanitize($email ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Log In</button>
        </form>
        <p class="auth-footer">Don't have an account? <a href="register.php">Create one</a></p>
        <p class="auth-footer" style="margin-top:8px; font-size:0.8rem;">Admin: admin@jobportal.com / admin123</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
