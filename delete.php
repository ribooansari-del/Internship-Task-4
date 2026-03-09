<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Redirect if not logged in or not editor/admin
require_editor();

// Check if ID is provided
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$id = (int)$_GET['id'];

// Check if confirmation is provided
if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
    // Show confirmation page
    showConfirmationPage($id, $pdo);
    exit();
}

// If confirmed, proceed with deletion
performDeletion($id, $pdo);

function showConfirmationPage($id, $pdo) {
    // Fetch post details for confirmation with prepared statement
    $stmt = $pdo->prepare("SELECT title, file_name FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$post) {
        header("Location: dashboard.php");
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Deletion - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .confirmation-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }
        .confirmation-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
        }
        .warning-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #ef4444, #f87171);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .post-title-box {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            border-left: 4px solid #ef4444;
            margin: 20px 0;
        }
        .role-info {
            font-size: 0.875rem;
            padding: 10px;
            border-radius: 8px;
            background: #f8f9fa;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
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
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Confirmation Page -->
    <div class="confirmation-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card confirmation-card border-0">
                        <div class="card-body p-5 text-center">
                            <!-- Warning Icon -->
                            <div class="warning-icon">
                                <i class="bi bi-exclamation-triangle text-white" style="font-size: 2.5rem;"></i>
                            </div>
                            
                            <!-- Title -->
                            <h2 class="fw-bold text-danger mb-3">Confirm Deletion</h2>
                            
                            <!-- Role Info -->
                            <div class="role-info">
                                <i class="bi bi-info-circle me-2"></i>
                                You are deleting this post as <strong><?php echo ucfirst($_SESSION['role']); ?></strong>
                            </div>
                            
                            <p class="text-muted mb-4">You are about to permanently delete this post. This action cannot be undone.</p>
                            
                            <!-- Post Details -->
                            <div class="post-title-box text-start">
                                <div class="d-flex align-items-start">
                                    <i class="bi bi-card-heading text-danger me-2 mt-1"></i>
                                    <div>
                                        <h6 class="fw-bold mb-1">Post Title:</h6>
                                        <p class="mb-0"><?php echo htmlspecialchars($post['title']); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- File Warning -->
                            <?php if ($post['file_name']): ?>
                                <div class="alert alert-warning text-start">
                                    <i class="bi bi-paperclip me-2"></i>
                                    <strong>Note:</strong> The attached file will also be permanently deleted from the server.
                                </div>
                            <?php endif; ?>
                            
                            <!-- Warning List -->
                            <div class="alert alert-danger text-start mb-4">
                                <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-octagon me-2"></i>This will:</h6>
                                <ul class="mb-0 ps-3">
                                    <li>Permanently delete the post</li>
                                    <li>Remove all associated content</li>
                                    <?php if ($post['file_name']): ?>
                                        <li>Delete the attached file</li>
                                    <?php endif; ?>
                                    <li>This action cannot be undone</li>
                                </ul>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="d-grid gap-3">
                                <a href="delete.php?id=<?php echo $id; ?>&confirm=yes" 
                                   class="btn btn-danger btn-lg py-3">
                                    <i class="bi bi-trash me-2"></i>Yes, Delete Permanently
                                </a>
                                <a href="dashboard.php" class="btn btn-outline-secondary btn-lg py-3">
                                    <i class="bi bi-x-circle me-2"></i>Cancel, Go Back
                                </a>
                            </div>
                            
                            <!-- Additional Warning -->
                            <div class="mt-4 pt-3 border-top">
                                <p class="text-muted small mb-0">
                                    <i class="bi bi-shield-exclamation me-1"></i>
                                    For security, this action requires explicit confirmation.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Blog Management System</h5>
                    <p class="mb-0">Secure content management</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Post ID: <strong><?php echo $id; ?></strong></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Confirmation Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add confirmation for delete button
            const deleteBtn = document.querySelector('.btn-danger');
            deleteBtn.addEventListener('click', function(e) {
                if (!confirm('Are you absolutely sure? This action cannot be undone.')) {
                    e.preventDefault();
                    return false;
                }
                
                // Show loading state
                deleteBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Deleting...';
                deleteBtn.disabled = true;
            });
        });
    </script>
</body>
</html>
<?php
}

function performDeletion($id, $pdo) {
    // First, get the file name to delete it with prepared statement
    $stmt = $pdo->prepare("SELECT file_name FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    // Delete the file if it exists
    if ($post && $post['file_name'] && file_exists("uploads/" . $post['file_name'])) {
        unlink("uploads/" . $post['file_name']);
    }

    // Delete post with prepared statement
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    if ($stmt->execute([$id])) {
        // Show success page before redirect
        showSuccessPage($id);
    } else {
        header("Location: dashboard.php?error=delete_failed");
        exit();
    }
}

function showSuccessPage($id) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deletion Successful - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .success-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        }
        .success-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            width: 100%;
        }
        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #10b981, #34d399);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: bounce 1s ease-in-out;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .countdown {
            font-size: 1.2rem;
            font-weight: bold;
            color: #4f46e5;
        }
        .role-info {
            font-size: 0.875rem;
            padding: 10px;
            border-radius: 8px;
            background: #f8f9fa;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body>
    <!-- Success Page -->
    <div class="success-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card success-card border-0">
                        <div class="card-body p-5 text-center">
                            <!-- Success Icon -->
                            <div class="success-icon">
                                <i class="bi bi-check-circle text-white" style="font-size: 2.5rem;"></i>
                            </div>
                            
                            <!-- Role Info -->
                            <div class="role-info">
                                <i class="bi bi-info-circle me-2"></i>
                                Post deleted by <strong><?php echo ucfirst($_SESSION['role']); ?></strong>
                            </div>
                            
                            <!-- Title -->
                            <h2 class="fw-bold text-success mb-3">Post Deleted Successfully!</h2>
                            <p class="text-muted mb-4">Post ID: <strong><?php echo $id; ?></strong> has been permanently removed from the system.</p>
                            
                            <!-- Success Message -->
                            <div class="alert alert-success text-start mb-4">
                                <div class="d-flex">
                                    <i class="bi bi-info-circle me-2 mt-1"></i>
                                    <div>
                                        <strong>Operation Completed:</strong>
                                        <ul class="mb-0 mt-2 ps-3">
                                            <li>Post content deleted from database</li>
                                            <li>Associated files removed from server</li>
                                            <li>All references cleared</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Auto Redirect Info -->
                            <div class="alert alert-info mb-4">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-arrow-clockwise me-2"></i>
                                    <div>
                                        Redirecting to dashboard in <span class="countdown">5</span> seconds...
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="d-grid gap-3">
                                <a href="dashboard.php" class="btn btn-success btn-lg py-3">
                                    <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard Now
                                </a>
                                <a href="index.php" class="btn btn-outline-primary btn-lg py-3">
                                    <i class="bi bi-house me-2"></i>Back to Home
                                </a>
                            </div>
                            
                            <!-- Additional Info -->
                            <div class="mt-4 pt-3 border-top">
                                <p class="text-muted small mb-0">
                                    <i class="bi bi-shield-check me-1"></i>
                                    Post deletion completed securely at <?php echo date('g:i a'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Auto Redirect Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let seconds = 5;
            const countdownElement = document.querySelector('.countdown');
            const countdownInterval = setInterval(function() {
                seconds--;
                countdownElement.textContent = seconds;
                
                if (seconds <= 0) {
                    clearInterval(countdownInterval);
                    window.location.href = 'dashboard.php?message=deleted';
                }
            }, 1000);
            
            // Also redirect on click of anywhere
            document.addEventListener('click', function() {
                clearInterval(countdownInterval);
                window.location.href = 'dashboard.php?message=deleted';
            });
        });
    </script>
</body>
</html>
<?php
    exit();
}
?>