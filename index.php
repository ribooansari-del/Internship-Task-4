<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('X-Content-Type-Options: nosniff');

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to get file icon based on extension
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
$postsPerPage = 6; // Number of posts per page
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
    <title>Blog Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .search-box {
            max-width: 500px;
            margin: 0 auto 30px;
        }
        .pagination-container {
            margin-top: 30px;
        }
        .post-card {
            transition: transform 0.3s;
        }
        .post-card:hover {
            transform: translateY(-5px);
        }
        .file-icon-large {
            font-size: 2rem;
            margin-right: 10px;
        }
        .role-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-left: 5px;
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
    <!-- Navigation with Bootstrap -->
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
                        <a class="nav-link active" href="index.php">Home</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Dashboard</a>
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
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Page Title -->
        <h1 class="text-center mb-4 text-primary">Latest Blog Posts</h1>
        
        <!-- Search Form -->
        <div class="search-box">
            <form method="GET" action="" class="d-flex">
                <input type="text" name="search" class="form-control me-2" 
                       placeholder="Search posts by title or content..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Search
                </button>
                <?php if (!empty($search)): ?>
                    <a href="index.php" class="btn btn-outline-secondary ms-2">Clear</a>
                <?php endif; ?>
            </form>
            
            <!-- Search Results Info -->
            <?php if (!empty($search)): ?>
                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle"></i> 
                    Found <strong><?php echo $totalPosts; ?></strong> post(s) matching: "<strong><?php echo htmlspecialchars($search); ?></strong>"
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Posts Count and Pagination Info -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <span class="text-muted">
                    Showing <?php echo count($posts); ?> of <?php echo $totalPosts; ?> posts
                    <?php if ($totalPages > 1): ?>
                        (Page <?php echo $currentPage; ?> of <?php echo $totalPages; ?>)
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <!-- Posts Grid -->
        <?php if (empty($posts)): ?>
            <div class="alert alert-warning text-center">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php if (!empty($search)): ?>
                    No posts found matching your search. Try different keywords.
                <?php else: ?>
                    No posts found. Be the first to create one!
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 post-card shadow-sm border-0">
                            <div class="card-body">
                                <h5 class="card-title text-truncate" title="<?php echo htmlspecialchars($post['title']); ?>">
                                    <?php echo htmlspecialchars($post['title']); ?>
                                </h5>
                                
                                <p class="card-text text-muted small">
                                    <i class="bi bi-calendar me-1"></i>
                                    <?php echo date('F j, Y, g:i a', strtotime($post['created_at'])); ?>
                                </p>
                                
                                <!-- Content Preview -->
                                <div class="post-excerpt mb-3">
                                    <?php 
                                    $content = strip_tags(htmlspecialchars($post['content']));
                                    $excerpt = strlen($content) > 150 ? substr($content, 0, 150) . '...' : $content;
                                    echo nl2br($excerpt);
                                    ?>
                                </div>
                                
                                <!-- File Attachment -->
                                <?php if ($post['file_name']): ?>
                                    <div class="file-attachment mb-3 p-3 bg-light rounded">
                                        <div class="d-flex align-items-center">
                                            <span class="file-icon-large"><?php echo getFileIcon($post['file_original_name']); ?></span>
                                            <div class="flex-grow-1">
                                                <strong>Attached File:</strong>
                                                <div class="mt-1">
                                                    <?php
                                                    $image_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                                                    $extension = pathinfo($post['file_original_name'], PATHINFO_EXTENSION);
                                                    $extension = strtolower($extension);
                                                    
                                                    if (in_array($extension, $image_extensions)): ?>
                                                        <div class="text-center">
                                                            <img src="uploads/<?php echo htmlspecialchars($post['file_name']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($post['file_original_name']); ?>"
                                                                 class="img-fluid rounded mb-2"
                                                                 style="max-height: 150px; object-fit: contain;">
                                                        </div>
                                                    <?php endif; ?>
                                                    <a href="uploads/<?php echo htmlspecialchars($post['file_name']); ?>" 
                                                       download="<?php echo htmlspecialchars($post['file_original_name']); ?>"
                                                       class="btn btn-sm btn-outline-primary w-100">
                                                        <i class="bi bi-download me-1"></i>
                                                        Download <?php echo htmlspecialchars($post['file_original_name']); ?>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Post Actions -->
                            <?php if (isLoggedIn() && can_edit_posts()): ?>
                                <div class="card-footer bg-transparent border-top-0">
                                    <div class="d-flex justify-content-between">
                                        <a href="edit.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a href="delete.php?id=<?php echo $post['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this post? This will also delete any attached file.')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation" class="pagination-container">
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
        <?php endif; ?>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Blog Management System</h5>
                    <p>A simple and powerful blog management platform.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Blog Management System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS and Icons -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</body>
</html>