<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Redirect if not logged in
require_login();

// Function to get file icon
function getFileIcon($filename) {
    $extension = pathinfo($filename, PATHINFO_EXTENSION);
    $extension = strtolower($extension);
    
    $icons = [
        'jpg' => '📷',
        'jpeg' => '📷',
        'png' => '🖼️',
        'gif' => '🎞️',
        'pdf' => '📄',
        'doc' => '📝',
        'docx' => '📝',
        'txt' => '📄'
    ];
    
    return isset($icons[$extension]) ? $icons[$extension] : '📎';
}

// ========== SEARCH FUNCTIONALITY ==========
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = '';
$searchParams = [];

if (!empty($search)) {
    $searchQuery = "WHERE (title LIKE :search OR content LIKE :search)";
    $searchParams[':search'] = '%' . sanitize($search) . '%';
}

// ========== PAGINATION FUNCTIONALITY ==========
$postsPerPage = 8; // Number of posts per page for dashboard
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($currentPage < 1) $currentPage = 1;

// Calculate offset
$offset = ($currentPage - 1) * $postsPerPage;

// Get total posts count with prepared statement
if (!empty($searchQuery)) {
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts $searchQuery");
    $countStmt->execute($searchParams);
} else {
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM posts");
    $countStmt->execute();
}
$totalPosts = $countStmt->fetchColumn();
$totalPages = ceil($totalPosts / $postsPerPage);

// Ensure current page is valid
if ($currentPage > $totalPages && $totalPages > 0) {
    $currentPage = $totalPages;
}

// Fetch posts with prepared statement
if (!empty($searchQuery)) {
    $stmt = $pdo->prepare("SELECT * FROM posts $searchQuery ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
    foreach ($searchParams as $key => $value) {
        $stmt->bindValue($key, $value);
    }
} else {
    $stmt = $pdo->prepare("SELECT * FROM posts ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
}

$stmt->bindValue(':limit', $postsPerPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 0;
            margin-bottom: 2rem;
            border-radius: 10px;
        }
        .stats-card {
            transition: transform 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .search-box {
            max-width: 400px;
        }
        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: bold;
            margin-left: 10px;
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
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
                    </li>
                    <?php if (can_edit_posts()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="create.php">Create Post</a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            <span class="role-badge role-<?php echo $_SESSION['role']; ?>">
                                <?php echo ucfirst($_SESSION['role']); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">My Posts</a></li>
                            <?php if (is_admin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="admin.php">Admin Panel</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Dashboard Header -->
        <div class="dashboard-header text-center">
            <div class="container">
                <h1 class="display-5 fw-bold mb-3">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                <p class="lead mb-4">Manage your blog posts from here.</p>
                <?php if (can_edit_posts()): ?>
                    <a href="create.php" class="btn btn-light btn-lg">
                        <i class="bi bi-plus-circle me-2"></i>Create New Post
                    </a>
                <?php else: ?>
                    <p class="text-light">You have view-only access. Contact admin for editing privileges.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card stats-card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h1 class="display-4 text-primary"><?php echo $totalPosts; ?></h1>
                        <p class="text-muted">Total Posts</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card stats-card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h1 class="display-4 text-success"><?php echo $postsPerPage; ?></h1>
                        <p class="text-muted">Posts Per Page</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card stats-card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <h1 class="display-4 text-info"><?php echo $totalPages; ?></h1>
                        <p class="text-muted">Total Pages</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Actions -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="search-box">
                    <form method="GET" action="" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" 
                               placeholder="Search your posts..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i>
                        </button>
                        <?php if (!empty($search)): ?>
                            <a href="dashboard.php" class="btn btn-outline-secondary ms-2">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
                
                <!-- Search Results Info -->
                <?php if (!empty($search)): ?>
                    <div class="alert alert-info mt-3">
                        <i class="bi bi-info-circle"></i> 
                        Found <strong><?php echo $totalPosts; ?></strong> post(s) matching: "<strong><?php echo htmlspecialchars($search); ?></strong>"
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="btn-group">
                    <?php if (can_edit_posts()): ?>
                        <a href="create.php" class="btn btn-success">
                            <i class="bi bi-plus-circle me-1"></i>New Post
                        </a>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-outline-primary">
                        <i class="bi bi-house me-1"></i>Home
                    </a>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_GET['message']) && $_GET['message'] == 'deleted'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>Post deleted successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error']) && $_GET['error'] == 'delete_failed'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>Failed to delete post. Please try again.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Posts Table -->
        <?php if (empty($posts)): ?>
            <div class="alert alert-warning text-center">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php if (!empty($search)): ?>
                    No posts found matching your search. Try different keywords.
                <?php else: ?>
                    No posts found. <?php if (can_edit_posts()): ?><a href="create.php" class="alert-link">Create your first post</a><?php endif; ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Title</th>
                            <th>Content Preview</th>
                            <th>Attachment</th>
                            <th>Created</th>
                            <?php if (can_edit_posts()): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($post['title']); ?></strong>
                                </td>
                                <td>
                                    <?php 
                                    $content = strip_tags(htmlspecialchars($post['content']));
                                    echo strlen($content) > 100 ? substr($content, 0, 100) . '...' : $content;
                                    ?>
                                </td>
                                <td>
                                    <?php if ($post['file_name']): ?>
                                        <span class="badge bg-info">
                                            <?php echo getFileIcon($post['file_original_name']); ?>
                                            <?php echo htmlspecialchars(pathinfo($post['file_original_name'], PATHINFO_EXTENSION)); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">None</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                                    </small>
                                </td>
                                <?php if (can_edit_posts()): ?>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-warning">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="delete.php?id=<?php echo $post['id']; ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this post? This will also delete any attached file.')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                            <a href="index.php#post-<?php echo $post['id']; ?>" class="btn btn-info">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <!-- Previous Page -->
                        <?php if ($currentPage > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $currentPage - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                    <i class="bi bi-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- Page Numbers -->
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $currentPage): ?>
                                <li class="page-item active">
                                    <span class="page-link"><?php echo $i; ?></span>
                                </li>
                            <?php elseif ($i == 1 || $i == $totalPages || ($i >= $currentPage - 2 && $i <= $currentPage + 2)): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php elseif ($i == $currentPage - 3 || $i == $currentPage + 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <!-- Next Page -->
                        <?php if ($currentPage < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $currentPage + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                    Next <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
            
            <!-- Pagination Info -->
            <div class="text-center text-muted mt-2">
                Showing <?php echo count($posts); ?> of <?php echo $totalPosts; ?> posts
                <?php if ($totalPages > 1): ?>
                    (Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?>)
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Dashboard - Blog Management System</h5>
                    <p>Manage your content with ease.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">
                        Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
                        <span class="role-badge role-<?php echo $_SESSION['role']; ?>">
                            <?php echo ucfirst($_SESSION['role']); ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS and Icons -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</body>
</html>