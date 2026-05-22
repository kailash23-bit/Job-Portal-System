<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';
$base = baseUrl();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="JobPulse — Find your dream job or hire top talent. A modern job portal connecting seekers and employers.">
    <title><?php echo isset($pageTitle) ? sanitize($pageTitle) . ' — JobPulse' : 'JobPulse — Job Portal'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base; ?>/css/style.css">
</head>
<body>

<!-- Navigation -->
<nav class="navbar" id="navbar">
    <div class="container nav-container">
        <a href="<?php echo $base; ?>/index.php" class="nav-logo">
            <i class="fas fa-bolt"></i> Job<span>Pulse</span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle menu">
            <span></span><span></span><span></span>
        </button>

        <ul class="nav-menu" id="navMenu">
            <li><a href="<?php echo $base; ?>/index.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>

            <?php if (isLoggedIn()): ?>

                <li><a href="<?php echo $base; ?>/dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>

                <?php if (hasRole('seeker')): ?>
                    <li><a href="<?php echo $base; ?>/user/jobs.php" class="nav-link"><i class="fas fa-briefcase"></i> Browse Jobs</a></li>
                    <li><a href="<?php echo $base; ?>/user/profile.php" class="nav-link"><i class="fas fa-user"></i> Profile</a></li>
                <?php elseif (hasRole('employer')): ?>
                    <li><a href="<?php echo $base; ?>/employer/post-job.php" class="nav-link"><i class="fas fa-plus-circle"></i> Post Job</a></li>
                    <li><a href="<?php echo $base; ?>/employer/applicants.php" class="nav-link"><i class="fas fa-users"></i> Applicants</a></li>
                <?php elseif (hasRole('admin')): ?>
                    <li><a href="<?php echo $base; ?>/admin/dashboard.php" class="nav-link"><i class="fas fa-shield-alt"></i> Admin Panel</a></li>
                <?php endif; ?>

                <li class="nav-user">
                    <span class="nav-user-name"><i class="fas fa-user-circle"></i> <?php echo sanitize($_SESSION['user_name']); ?></span>
                    <a href="<?php echo $base; ?>/logout.php" class="btn btn-sm btn-outline">Logout</a>
                </li>
            <?php else: ?>
                <li><a href="<?php echo $base; ?>/login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                <li><a href="<?php echo $base; ?>/register.php" class="btn btn-primary btn-sm">Get Started</a></li>
            <?php endif; ?>
        </ul>
    </div>
</nav>

<!-- Flash Messages -->
<?php if ($flash): ?>
<div class="flash-message flash-<?php echo sanitize($flash['type']); ?>" id="flashMessage">
    <div class="container">
        <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : ($flash['type'] === 'error' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
        <span><?php echo sanitize($flash['message']); ?></span>
        <button class="flash-close" onclick="this.parentElement.parentElement.remove()"><i class="fas fa-times"></i></button>
    </div>
</div>
<?php endif; ?>

<main class="main-content">
