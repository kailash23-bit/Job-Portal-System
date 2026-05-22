<?php
/**
 * Reusable Helper Functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize output to prevent XSS
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if logged-in user has a specific role
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Require login — redirect to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to access this page.');
        redirect(baseUrl() . '/login.php');
    }
}

/**
 * Require a specific role — redirect with error if unauthorized
 */
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect(baseUrl() . '/dashboard.php');
    }
}

/**
 * Set a flash message in session
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate CSRF token
 */
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Human-readable time ago
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

/**
 * Get the base URL dynamically
 */
function baseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    // Find the root of the project
    $rootDir = str_replace('\\', '/', $scriptDir);
    // Remove subdirectories like /user, /employer, /admin
    $rootDir = preg_replace('#/(user|employer|admin|includes)$#', '', $rootDir);
    return $protocol . '://' . $host . rtrim($rootDir, '/');
}

/**
 * Format salary display
 */
function formatSalary($salary) {
    if (empty($salary)) return 'Negotiable';
    return sanitize($salary);
}

/**
 * Get job type badge class
 */
function jobTypeBadge($type) {
    $classes = [
        'full-time'   => 'badge-primary',
        'part-time'   => 'badge-warning',
        'remote'      => 'badge-success',
        'internship'  => 'badge-info',
    ];
    return $classes[$type] ?? 'badge-secondary';
}

/**
 * Get application status badge class
 */
function statusBadge($status) {
    $classes = [
        'pending'  => 'badge-warning',
        'reviewed' => 'badge-info',
        'accepted' => 'badge-success',
        'rejected' => 'badge-danger',
        'open'     => 'badge-success',
        'closed'   => 'badge-danger',
    ];
    return $classes[$status] ?? 'badge-secondary';
}
