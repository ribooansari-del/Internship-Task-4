<?php
// db.php - Secure database connection with prepared statements and security functions

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create connection with prepared statements
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Security functions
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

// CSRF protection
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

// Check user role
function has_role($role) {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    $role_hierarchy = [
        'user' => 1,
        'editor' => 2,
        'admin' => 3
    ];
    
    $user_role = $_SESSION['role'];
    
    // User can access if their role level is >= required role level
    return isset($role_hierarchy[$user_role]) && 
           $role_hierarchy[$user_role] >= $role_hierarchy[$role];
}

// Check if user can edit posts
function can_edit_posts() {
    return has_role('editor') || has_role('admin');
}

// Check if user is admin
function is_admin() {
    return has_role('admin');
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Require login middleware
function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

// Require role middleware
function require_role($role) {
    require_login();
    if (!has_role($role)) {
        header("Location: dashboard.php?error=unauthorized");
        exit();
    }
}

// Require editor or admin for posts
function require_editor() {
    require_login();
    if (!can_edit_posts()) {
        header("Location: dashboard.php?error=unauthorized");
        exit();
    }
}
?>