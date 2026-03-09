<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Redirect if not logged in or not editor/admin
require_editor();

// Check if ID is provided and valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$id = (int)$_GET['id'];

// Fetch post with prepared statement
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    header("Location: dashboard.php");
    exit();
}

// File upload function with validation
function uploadFile($file) {
    // Check if file was uploaded
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'File upload failed'];
    }
    
    $target_dir = "uploads/";
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    // Generate unique filename
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = uniqid() . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Server-side validation
    $errors = [];
    
    // Check file size (max 5MB)
    if ($file["size"] > 5000000) {
        $errors[] = 'File size too large. Maximum size is 5MB';
    }
    
    // Allow certain file formats
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
    if (!in_array($file_extension, $allowed_types)) {
        $errors[] = 'Invalid file type. Allowed: JPG, PNG, GIF, PDF, DOC, DOCX, TXT';
    }
    
    // Check for malicious files
    $check = getimagesize($file["tmp_name"]);
    if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'gif']) && $check === false) {
        $errors[] = 'File is not a valid image';
    }
    
    // Check file name for security
    if (preg_match('/[^\w\.\-]/', $file["name"])) {
        $errors[] = 'Invalid file name';
    }
    
    if (!empty($errors)) {
        return ['error' => implode('. ', $errors)];
    }
    
    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return [
            'success' => true,
            'file_name' => $new_filename,
            'original_name' => sanitize($file["name"])
        ];
    }
    
    return ['error' => 'File upload failed'];
}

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

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $title = sanitize(trim($_POST['title']));
        $content = sanitize(trim($_POST['content']));
        
        // Server-side validation
        $errors = [];
        
        if (empty($title)) {
            $errors[] = 'Title is required';
        }
        
        if (empty($content)) {
            $errors[] = 'Content is required';
        }
        
        if (strlen($title) > 255) {
            $errors[] = 'Title cannot exceed 255 characters';
        }
        
        if (strlen($content) < 10) {
            $errors[] = 'Content must be at least 10 characters';
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            $file_name = $post['file_name'];
            $file_original_name = $post['file_original_name'];
            
            // Handle file upload if new file is provided
            if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
                // Delete old file if exists
                if ($file_name && file_exists("uploads/" . $file_name)) {
                    unlink("uploads/" . $file_name);
                }
                
                $upload_result = uploadFile($_FILES['file']);
                if (isset($upload_result['error'])) {
                    $error = $upload_result['error'];
                } else {
                    $file_name = $upload_result['file_name'];
                    $file_original_name = $upload_result['original_name'];
                }
            }
            
            // Handle file removal if checkbox is checked
            if (isset($_POST['remove_file']) && $_POST['remove_file'] == '1') {
                if ($file_name && file_exists("uploads/" . $file_name)) {
                    unlink("uploads/" . $file_name);
                }
                $file_name = null;
                $file_original_name = null;
            }
            
            if (!$error) {
                // Update post with prepared statement
                $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ?, file_name = ?, file_original_name = ? WHERE id = ?");
                
                if ($stmt->execute([$title, $content, $file_name, $file_original_name, $id])) {
                    $success = 'Post updated successfully!';
                    $post['title'] = $title;
                    $post['content'] = $content;
                    $post['file_name'] = $file_name;
                    $post['file_original_name'] = $file_original_name;
                } else {
                    $error = 'Failed to update post. Please try again.';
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
    <title>Edit Post - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .edit-container {
            min-height: calc(100vh - 150px);
            padding: 20px 0;
        }
        .edit-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .form-control, .form-select {
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus, .form-select:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 0.25rem rgba(79, 70, 229, 0.25);
        }
        .btn-update {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-update:hover {
            background: linear-gradient(135deg, #4338ca, #4f46e5);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }
        .current-file-card {
            border-left: 4px solid #4f46e5;
            background: linear-gradient(135deg, #f8f9fa, #f1f5f9);
        }
        .file-upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 8px;
            padding: 30px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        .file-upload-area:hover {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.05);
        }
        .file-upload-area.dragover {
            border-color: #4f46e5;
            background: rgba(79, 70, 229, 0.1);
        }
        .file-preview {
            display: none;
            margin-top: 15px;
            padding: 15px;
            border-radius: 8px;
            background: #f8f9fa;
        }
        .character-count {
            font-size: 0.875rem;
            color: #6c757d;
            text-align: right;
        }
        .file-icon-large {
            font-size: 2.5rem;
            color: #4f46e5;
            margin-bottom: 15px;
        }
        .role-info {
            font-size: 0.875rem;
            padding: 10px;
            border-radius: 8px;
            background: #f8f9fa;
            margin-top: 10px;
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
                    <li class="nav-item">
                        <a class="nav-link" href="create.php">
                            <i class="bi bi-plus-circle me-1"></i>Create
                        </a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?>
                            <span class="badge bg-success"><?php echo ucfirst($_SESSION['role']); ?></span>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">My Posts</a></li>
                            <li><a class="dropdown-item" href="create.php">Create Post</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Edit Post Form -->
    <div class="edit-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card edit-card border-0">
                        <div class="card-body p-5">
                            <!-- Header -->
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <h2 class="fw-bold text-primary mb-1">
                                        <i class="bi bi-pencil-square me-2"></i>Edit Post
                                    </h2>
                                    <p class="text-muted mb-0">Update your post content and attachments</p>
                                    
                                    <!-- Role Info -->
                                    <div class="role-info">
                                        <i class="bi bi-info-circle me-2"></i>
                                        You are editing this post as <strong><?php echo ucfirst($_SESSION['role']); ?></strong>
                                    </div>
                                </div>
                                <div class="badge bg-info fs-6">
                                    ID: <?php echo $id; ?>
                                </div>
                            </div>

                            <!-- Error Message -->
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    <?php echo $error; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Success Message -->
                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    <i class="bi bi-check-circle me-2"></i>
                                    <?php echo $success; ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    <div class="mt-2">
                                        <a href="dashboard.php" class="btn btn-sm btn-outline-success me-2">
                                            <i class="bi bi-eye me-1"></i>View All Posts
                                        </a>
                                        <a href="index.php" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-house me-1"></i>Go to Home
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Current File Display -->
                            <?php if ($post['file_name']): ?>
                                <div class="card current-file-card mb-4">
                                    <div class="card-body">
                                        <h5 class="card-title fw-semibold mb-3">
                                            <i class="bi bi-paperclip me-2"></i>Current Attachment
                                        </h5>
                                        <div class="d-flex align-items-start">
                                            <div class="me-3">
                                                <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center" 
                                                     style="width: 50px; height: 50px;">
                                                    <span class="text-white fs-5"><?php echo getFileIcon($post['file_original_name']); ?></span>
                                                </div>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($post['file_original_name']); ?></h6>
                                                        <div class="text-muted small">
                                                            <?php
                                                            $file_path = "uploads/" . $post['file_name'];
                                                            if (file_exists($file_path)) {
                                                                $file_size = filesize($file_path);
                                                                echo formatFileSize($file_size);
                                                            }
                                                            ?>
                                                            • Uploaded: <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                                                        </div>
                                                    </div>
                                                    <div class="btn-group">
                                                        <a href="uploads/<?php echo htmlspecialchars($post['file_name']); ?>" 
                                                           target="_blank" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-eye me-1"></i>View
                                                        </a>
                                                        <a href="uploads/<?php echo htmlspecialchars($post['file_name']); ?>" 
                                                           download="<?php echo htmlspecialchars($post['file_original_name']); ?>"
                                                           class="btn btn-sm btn-outline-success">
                                                            <i class="bi bi-download me-1"></i>Download
                                                        </a>
                                                    </div>
                                                </div>
                                                
                                                <!-- Image Preview -->
                                                <?php
                                                $image_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                                                $extension = pathinfo($post['file_original_name'], PATHINFO_EXTENSION);
                                                $extension = strtolower($extension);
                                                
                                                if (in_array($extension, $image_extensions)): ?>
                                                    <div class="mt-3 text-center">
                                                        <img src="uploads/<?php echo htmlspecialchars($post['file_name']); ?>" 
                                                             alt="<?php echo htmlspecialchars($post['file_original_name']); ?>"
                                                             class="img-fluid rounded"
                                                             style="max-height: 200px; object-fit: contain;">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Edit Post Form -->
                            <form method="POST" action="" enctype="multipart/form-data" id="editPostForm">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                
                                <div class="mb-4">
                                    <label for="title" class="form-label fw-semibold">
                                        <i class="bi bi-card-heading me-1"></i>Post Title *
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="title" 
                                           name="title" 
                                           value="<?php echo htmlspecialchars($post['title']); ?>" 
                                           placeholder="Enter post title" 
                                           required
                                           maxlength="255">
                                    <div class="character-count mt-1">
                                        <span id="titleCount"><?php echo strlen($post['title']); ?></span>/255 characters
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="content" class="form-label fw-semibold">
                                        <i class="bi bi-text-paragraph me-1"></i>Content *
                                    </label>
                                    <textarea class="form-control" 
                                              id="content" 
                                              name="content" 
                                              rows="8" 
                                              placeholder="Write your post content here..." 
                                              required><?php echo htmlspecialchars($post['content']); ?></textarea>
                                    <div class="character-count mt-1">
                                        <span id="contentCount"><?php echo strlen($post['content']); ?></span> characters (minimum 10)
                                    </div>
                                </div>
                                
                                <!-- File Management Section -->
                                <div class="mb-4">
                                    <label class="form-label fw-semibold">
                                        <i class="bi bi-paperclip me-1"></i>File Management
                                    </label>
                                    
                                    <!-- File Upload Area (for new/replacement file) -->
                                    <div class="file-upload-area mb-3" id="fileUploadArea">
                                        <input type="file" 
                                               id="file" 
                                               name="file" 
                                               class="d-none"
                                               accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx,.txt">
                                        <div class="file-icon-large">
                                            <i class="bi bi-cloud-arrow-up"></i>
                                        </div>
                                        <h5 class="mb-2">Upload New File</h5>
                                        <p class="text-muted mb-3">Drag & drop or click to browse</p>
                                        <div class="text-muted small">
                                            This will replace the current file
                                        </div>
                                    </div>
                                    
                                    <!-- File Preview -->
                                    <div class="file-preview" id="filePreview">
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <i class="bi bi-file-earmark-text" style="font-size: 2rem; color: #4f46e5;"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-semibold" id="fileName">No file selected</div>
                                                <div class="text-muted small" id="fileSize">-</div>
                                            </div>
                                            <div>
                                                <button type="button" class="btn btn-sm btn-outline-danger" id="removeFile">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Remove Current File Option -->
                                    <?php if ($post['file_name']): ?>
                                        <div class="form-check mt-3">
                                            <input class="form-check-input" 
                                                   type="checkbox" 
                                                   name="remove_file" 
                                                   value="1" 
                                                   id="removeFileCheckbox">
                                            <label class="form-check-label text-danger fw-semibold" for="removeFileCheckbox">
                                                <i class="bi bi-trash me-1"></i>Remove current file from post
                                            </label>
                                            <div class="form-text text-danger">
                                                This will permanently delete the file from the server.
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="d-flex gap-3">
                                    <button type="submit" class="btn btn-update text-white flex-grow-1">
                                        <i class="bi bi-check-circle me-2"></i>Update Post
                                    </button>
                                    <a href="dashboard.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-circle me-2"></i>Cancel
                                    </a>
                                </div>
                                
                                <!-- Post Info -->
                                <div class="mt-4 pt-3 border-top">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="bi bi-calendar me-1"></i>
                                                Created: <?php echo date('F j, Y, g:i a', strtotime($post['created_at'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-6 text-md-end">
                                            <small class="text-muted">
                                                Last updated: <?php echo date('F j, Y, g:i a'); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </form>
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
                    <p class="mb-0">Editing post ID: <?php echo $id; ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">Logged in as: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> 
                    <span class="badge bg-success"><?php echo ucfirst($_SESSION['role']); ?></span></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Helper function for file size -->
    <?php
    function formatFileSize($bytes) {
        if ($bytes == 0) return '0 Bytes';
        $k = 1024;
        $sizes = ['Bytes', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes) / log($k));
        return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }
    ?>
    
    <!-- Enhanced Form Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const titleInput = document.getElementById('title');
            const contentInput = document.getElementById('content');
            const titleCount = document.getElementById('titleCount');
            const contentCount = document.getElementById('contentCount');
            const fileUploadArea = document.getElementById('fileUploadArea');
            const fileInput = document.getElementById('file');
            const filePreview = document.getElementById('filePreview');
            const fileName = document.getElementById('fileName');
            const fileSize = document.getElementById('fileSize');
            const removeFileBtn = document.getElementById('removeFile');
            const removeFileCheckbox = document.getElementById('removeFileCheckbox');
            const form = document.getElementById('editPostForm');
            
            // Character counter for title
            titleInput.addEventListener('input', function() {
                titleCount.textContent = this.value.length;
                if (this.value.length > 240) {
                    titleCount.classList.add('text-danger');
                } else {
                    titleCount.classList.remove('text-danger');
                }
            });
            
            // Character counter for content
            contentInput.addEventListener('input', function() {
                contentCount.textContent = this.value.length;
                if (this.value.length < 10) {
                    contentCount.classList.add('text-danger');
                } else {
                    contentCount.classList.remove('text-danger');
                }
            });
            
            // File upload drag & drop
            fileUploadArea.addEventListener('click', function() {
                fileInput.click();
            });
            
            fileInput.addEventListener('change', function(e) {
                if (this.files && this.files[0]) {
                    showFilePreview(this.files[0]);
                    // Uncheck remove file checkbox if new file is selected
                    if (removeFileCheckbox) {
                        removeFileCheckbox.checked = false;
                    }
                }
            });
            
            // Drag & drop functionality
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, preventDefaults, false);
            });
            
            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, highlight, false);
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, unhighlight, false);
            });
            
            function highlight() {
                fileUploadArea.classList.add('dragover');
            }
            
            function unhighlight() {
                fileUploadArea.classList.remove('dragover');
            }
            
            fileUploadArea.addEventListener('drop', function(e) {
                const dt = e.dataTransfer;
                const files = dt.files;
                
                if (files && files[0]) {
                    fileInput.files = files;
                    showFilePreview(files[0]);
                    // Uncheck remove file checkbox if new file is dropped
                    if (removeFileCheckbox) {
                        removeFileCheckbox.checked = false;
                    }
                }
            });
            
            // Remove file from upload
            removeFileBtn.addEventListener('click', function() {
                fileInput.value = '';
                filePreview.style.display = 'none';
                fileUploadArea.style.display = 'block';
            });
            
            function showFilePreview(file) {
                // Validate file size (5MB)
                const maxSize = 5 * 1024 * 1024; // 5MB in bytes
                if (file.size > maxSize) {
                    alert('File size exceeds 5MB limit. Please choose a smaller file.');
                    fileInput.value = '';
                    return;
                }
                
                // Validate file type
                const allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
                const fileExtension = file.name.split('.').pop().toLowerCase();
                if (!allowedTypes.includes(fileExtension)) {
                    alert('Invalid file type. Please select an image, PDF, or document file.');
                    fileInput.value = '';
                    return;
                }
                
                // Show preview
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);
                filePreview.style.display = 'block';
                fileUploadArea.style.display = 'none';
            }
            
            function formatFileSize(bytes) {
                if (bytes === 0) return '0 Bytes';
                const k = 1024;
                const sizes = ['Bytes', 'KB', 'MB', 'GB'];
                const i = Math.floor(Math.log(bytes) / Math.log(k));
                return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
            }
            
            // Form validation
            form.addEventListener('submit', function(e) {
                const title = titleInput.value.trim();
                const content = contentInput.value.trim();
                
                if (!title || !content) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                    return;
                }
                
                if (title.length < 3) {
                    e.preventDefault();
                    alert('Title should be at least 3 characters long.');
                    titleInput.focus();
                    return;
                }
                
                if (content.length < 10) {
                    e.preventDefault();
                    alert('Content should be at least 10 characters long.');
                    contentInput.focus();
                    return;
                }
                
                // Validate file if selected
                if (fileInput.files.length > 0) {
                    const file = fileInput.files[0];
                    const maxSize = 5 * 1024 * 1024;
                    const allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
                    const fileExtension = file.name.split('.').pop().toLowerCase();
                    
                    if (file.size > maxSize) {
                        e.preventDefault();
                        alert('File size exceeds 5MB limit.');
                        return;
                    }
                    
                    if (!allowedTypes.includes(fileExtension)) {
                        e.preventDefault();
                        alert('Invalid file type. Allowed types: JPG, PNG, GIF, PDF, DOC, DOCX, TXT');
                        return;
                    }
                }
                
                // Confirm if removing file
                if (removeFileCheckbox && removeFileCheckbox.checked) {
                    if (!confirm('Are you sure you want to remove the current file? This action cannot be undone.')) {
                        e.preventDefault();
                        removeFileCheckbox.checked = false;
                    }
                }
            });
        });
    </script>
</body>
</html>