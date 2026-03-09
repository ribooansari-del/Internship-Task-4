<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Redirect if not logged in or not admin
require_role('admin');

// Get statistics with prepared statements
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users");
$stmt->execute();
$total_users = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts");
$stmt->execute();
$total_posts = $stmt->fetchColumn();

// Get user statistics by role
$stmt = $pdo->prepare("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$stmt->execute();
$role_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent users (removed created_at)
$stmt = $pdo->prepare("SELECT id, username, role FROM users ORDER BY id DESC LIMIT 10");
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent posts (removed created_at)
$stmt = $pdo->prepare("SELECT id, title FROM posts ORDER BY id DESC LIMIT 10");
$stmt->execute();
$recent_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle user role update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_role'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $user_id = (int)$_POST['user_id'];
        $new_role = sanitize($_POST['role']);
        
        // Validate role
        if (!in_array($new_role, ['user', 'editor', 'admin'])) {
            $error = 'Invalid role selected';
        } else {
            // Prevent admin from changing their own role
            if ($user_id == $_SESSION['user_id']) {
                $error = 'You cannot change your own role';
            } else {
                // Update role with prepared statement
                $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                if ($stmt->execute([$new_role, $user_id])) {
                    $success = 'User role updated successfully';
                    // Refresh recent users data
                    $stmt = $pdo->prepare("SELECT id, username, role FROM users ORDER BY id DESC LIMIT 10");
                    $stmt->execute();
                    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $error = 'Failed to update user role';
                }
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .admin-container {
            min-height: calc(100vh - 150px);
            padding: 20px 0;
        }
        .admin-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .stats-card {
            transition: transform 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: bold;
        }
        .role-user {
            background-color: #6c757d;
            color: white;
        }
        .role-editor {
            background-color: #28a745;
            color: white;
        }
        .role-admin {
            background-color: #dc3545;
            color: white;
        }
        .admin-header {
            background: linear-gradient(135deg, #dc3545, #fd7e14);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            border-radius: 10px;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }
        .current-user {
            background-color: rgba(13, 110, 253, 0.1) !important;
        }
        .role-select-form {
            display: inline-block;
            min-width: 120px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-journal-text me-2"></i>Blog System
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <?php if (can_edit_posts()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="create.php">
                                <i class="bi bi-plus-circle me-1"></i>Create
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            <span class="role-badge role-<?php echo $_SESSION['role']; ?>">
                                <?php echo ucfirst($_SESSION['role']); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">My Posts</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item active" href="admin.php">Admin Panel</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Admin Panel -->
    <div class="admin-container">
        <div class="container">
            <!-- Admin Header -->
            <div class="admin-header text-center">
                <div class="container">
                    <h1 class="display-5 fw-bold mb-3">Admin Panel</h1>
                    <p class="lead mb-4">Manage users, posts, and system settings</p>
                </div>
            </div>

            <!-- Messages -->
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <h1 class="display-4 text-primary"><?php echo $total_users; ?></h1>
                            <p class="text-muted">Total Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <h1 class="display-4 text-success"><?php echo $total_posts; ?></h1>
                            <p class="text-muted">Total Posts</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <h1 class="display-4 text-info">
                                <?php 
                                $admin_count = 0;
                                foreach ($role_stats as $stat) {
                                    if ($stat['role'] == 'admin') {
                                        $admin_count = $stat['count'];
                                        break;
                                    }
                                }
                                echo $admin_count;
                                ?>
                            </h1>
                            <p class="text-muted">Admins</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card stats-card border-0 shadow-sm">
                        <div class="card-body text-center">
                            <h1 class="display-4 text-warning">
                                <?php 
                                $editor_count = 0;
                                foreach ($role_stats as $stat) {
                                    if ($stat['role'] == 'editor') {
                                        $editor_count = $stat['count'];
                                        break;
                                    }
                                }
                                echo $editor_count;
                                ?>
                            </h1>
                            <p class="text-muted">Editors</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Management -->
            <div class="card admin-card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-people me-2"></i>User Management</h5>
                    <small class="opacity-75">Click on role dropdown to change user permissions</small>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_users)): ?>
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle me-2"></i>No users found in the system.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Current Role</th>
                                        <th>Change Role</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_users as $user): ?>
                                        <tr class="<?php echo ($user['id'] == $_SESSION['user_id']) ? 'current-user' : ''; ?>">
                                            <td><?php echo $user['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                                <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                    <span class="badge bg-primary ms-2">Current User</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="role-badge role-<?php echo $user['role']; ?>">
                                                    <?php echo ucfirst($user['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" action="" class="role-select-form">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="update_role" value="1">
                                                    <div class="input-group input-group-sm">
                                                        <select name="role" class="form-select form-select-sm" 
                                                                onchange="this.form.submit()" 
                                                                <?php echo ($user['id'] == $_SESSION['user_id']) ? 'disabled' : ''; ?>>
                                                            <option value="user" <?php echo ($user['role'] == 'user') ? 'selected' : ''; ?>>User</option>
                                                            <option value="editor" <?php echo ($user['role'] == 'editor') ? 'selected' : ''; ?>>Editor</option>
                                                            <option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                                        </select>
                                                    </div>
                                                </form>
                                            </td>
                                            <td>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-muted small">(Cannot delete self)</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Posts -->
            <div class="card admin-card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-file-text me-2"></i>Recent Posts</h5>
                    <small class="opacity-75">Last 10 posts created in the system</small>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_posts)): ?>
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle me-2"></i>No posts found in the system.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_posts as $post): ?>
                                        <tr>
                                            <td><?php echo $post['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($post['title']); ?></strong>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-warning">
                                                        <i class="bi bi-pencil"></i> Edit
                                                    </a>
                                                    <a href="delete.php?id=<?php echo $post['id']; ?>" 
                                                       class="btn btn-danger" 
                                                       onclick="return confirm('Are you sure you want to delete this post?')">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- System Information -->
            <div class="card admin-card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Information</h5>
                    <small class="opacity-75">Current system status and statistics</small>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="bi bi-server me-2"></i>Server Information:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <tbody>
                                        <tr>
                                            <th>PHP Version:</th>
                                            <td><?php echo phpversion(); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Server Software:</th>
                                            <td><?php echo htmlspecialchars($_SERVER['SERVER_SOFTWARE']); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Database:</th>
                                            <td>MySQL (PDO)</td>
                                        </tr>
                                        <tr>
                                            <th>Session Status:</th>
                                            <td>
                                                <span class="badge bg-success">Active</span>
                                                <?php echo session_status() === PHP_SESSION_ACTIVE ? ' (User: ' . htmlspecialchars($_SESSION['username']) . ')' : ''; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Current Time:</th>
                                            <td><?php echo date('Y-m-d H:i:s'); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="bi bi-bar-chart me-2"></i>Role Statistics:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Role</th>
                                            <th>Count</th>
                                            <th>Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($role_stats as $stat): ?>
                                            <tr>
                                                <td>
                                                    <span class="role-badge role-<?php echo $stat['role']; ?>">
                                                        <?php echo ucfirst($stat['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $stat['count']; ?></td>
                                                <td>
                                                    <?php 
                                                    $percentage = $total_users > 0 ? round(($stat['count'] / $total_users) * 100, 1) : 0;
                                                    echo $percentage . '%';
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="table-primary">
                                            <td><strong>Total Users</strong></td>
                                            <td colspan="2"><strong><?php echo $total_users; ?></strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Admin Actions -->
            <div class="card admin-card mt-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Admin Actions</h5>
                    <small class="opacity-75">System maintenance and security actions</small>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="bi bi-database-check text-primary" style="font-size: 2rem;"></i>
                                    <h6 class="mt-2">Database Backup</h6>
                                    <p class="text-muted small">Create backup of all data</p>
                                    <button class="btn btn-outline-primary btn-sm" onclick="alert('Database backup functionality would be implemented here.')">
                                        <i class="bi bi-download me-1"></i>Backup Now
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="bi bi-trash text-danger" style="font-size: 2rem;"></i>
                                    <h6 class="mt-2">Clear Cache</h6>
                                    <p class="text-muted small">Clear system cache files</p>
                                    <button class="btn btn-outline-danger btn-sm" onclick="alert('Cache clearing functionality would be implemented here.')">
                                        <i class="bi bi-arrow-clockwise me-1"></i>Clear Cache
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="bi bi-file-earmark-text text-success" style="font-size: 2rem;"></i>
                                    <h6 class="mt-2">System Logs</h6>
                                    <p class="text-muted small">View system activity logs</p>
                                    <button class="btn btn-outline-success btn-sm" onclick="alert('Log viewer would be implemented here.')">
                                        <i class="bi bi-eye me-1"></i>View Logs
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Admin Panel - Blog System</h5>
                    <p class="mb-0">Secure administration interface</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        <i class="bi bi-person-circle me-1"></i>
                        Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
                        <span class="role-badge role-admin ms-2">Admin</span>
                    </p>
                    <p class="mb-0">
                        <i class="bi bi-shield-check me-1"></i>
                        Access Level: <span class="text-success">Full System Access</span>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Admin Scripts -->
    <script>
        function confirmDelete(userId, username) {
            if (confirm('⚠️ Are you sure you want to delete user "' + username + '"?\n\nThis action will:\n• Permanently delete the user account\n• Remove all user data\n• This cannot be undone!')) {
                // In a real system, you would have a delete_user.php endpoint
                alert('🚨 User deletion functionality would redirect to delete_user.php?id=' + userId + '\n\nFor demonstration purposes only.');
                // window.location.href = 'delete_user.php?id=' + userId;
            }
        }
        
        // Auto-refresh user list after role change
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelects = document.querySelectorAll('select[name="role"]');
            roleSelects.forEach(select => {
                select.addEventListener('change', function() {
                    const form = this.form;
                    const userRow = form.closest('tr');
                    const username = userRow.querySelector('strong').textContent;
                    
                    if (confirm('Change role for user "' + username + '"?')) {
                        const submitBtn = document.createElement('button');
                        submitBtn.type = 'submit';
                        submitBtn.style.display = 'none';
                        form.appendChild(submitBtn);
                        submitBtn.click();
                    } else {
                        // Reset to original value
                        form.reset();
                    }
                });
            });
        });
    </script>
</body>
</html>