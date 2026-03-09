<?php
session_start();
require_once 'db.php'; // Add secure database connection

// Set security headers
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = sanitize(trim($_POST['username']));
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $role = sanitize($_POST['role']);
        
        // Server-side validation
        $errors = [];
        
        if (empty($username) || empty($password) || empty($confirm_password)) {
            $errors[] = 'Please fill in all fields';
        }
        
        if (strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters';
        }
        
        if (strlen($username) > 50) {
            $errors[] = 'Username cannot exceed 50 characters';
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers and underscores';
        }
        
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match';
        }
        
        if (!in_array($role, ['user', 'editor', 'admin'])) {
            $errors[] = 'Invalid role selected';
        }
        
        // Check if username exists using prepared statement
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            
            if ($stmt->rowCount() > 0) {
                $errors[] = 'Username already exists';
            }
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        } else {
            // Create user with prepared statement
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            
            if ($stmt->execute([$username, $hashed_password, $role])) {
                $success = 'Registration successful! You can now login.';
                $username = '';
            } else {
                $error = 'Registration failed. Please try again.';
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
    <title>Register - Blog System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .register-container {
            min-height: calc(100vh - 150px);
            display: flex;
            align-items: center;
        }
        .register-card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .form-control {
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .form-control:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 0.25rem rgba(79, 70, 229, 0.25);
        }
        .btn-register {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #4338ca, #4f46e5);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }
        .password-requirements {
            font-size: 0.875rem;
            color: #6c757d;
        }
        .requirement-item {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }
        .requirement-item i {
            font-size: 0.75rem;
            margin-right: 8px;
        }
        .role-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-left: 8px;
        }
        .role-user {
            background: #6c757d;
            color: white;
        }
        .role-editor {
            background: #28a745;
            color: white;
        }
        .role-admin {
            background: #dc3545;
            color: white;
        }
        .role-info {
            font-size: 0.875rem;
            padding: 8px;
            border-radius: 5px;
            margin-top: 5px;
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
                        <a class="nav-link" href="login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="register.php">
                            <i class="bi bi-person-plus me-1"></i>Register
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house me-1"></i>Home
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Register Form -->
    <div class="register-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-7 col-lg-6">
                    <div class="card register-card border-0">
                        <div class="card-body p-5">
                            <!-- Header -->
                            <div class="text-center mb-4">
                                <div class="rounded-circle bg-primary d-inline-flex align-items-center justify-content-center mb-3" 
                                     style="width: 70px; height: 70px;">
                                    <i class="bi bi-person-plus-fill text-white" style="font-size: 2rem;"></i>
                                </div>
                                <h2 class="fw-bold text-primary">Create Account</h2>
                                <p class="text-muted">Join our blogging community</p>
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
                                </div>
                            <?php endif; ?>

                            <!-- Register Form -->
                            <form method="POST" action="" id="registerForm">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                
                                <div class="mb-4">
                                    <label for="username" class="form-label fw-semibold">
                                        <i class="bi bi-person me-1"></i>Username
                                    </label>
                                    <input type="text" 
                                           class="form-control" 
                                           id="username" 
                                           name="username" 
                                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                                           placeholder="Choose a username" 
                                           required>
                                    <div class="form-text">3-50 characters, letters, numbers and underscores only</div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="password" class="form-label fw-semibold">
                                        <i class="bi bi-lock me-1"></i>Password
                                    </label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="password" 
                                           name="password" 
                                           placeholder="Create a password" 
                                           required>
                                    
                                    <!-- Password Requirements -->
                                    <div class="password-requirements mt-2">
                                        <div class="requirement-item">
                                            <i class="bi bi-circle" id="lengthIcon"></i>
                                            <span>At least 8 characters</span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="confirm_password" class="form-label fw-semibold">
                                        <i class="bi bi-lock-fill me-1"></i>Confirm Password
                                    </label>
                                    <input type="password" 
                                           class="form-control" 
                                           id="confirm_password" 
                                           name="confirm_password" 
                                           placeholder="Re-enter your password" 
                                           required>
                                    <div class="form-text" id="passwordMatch"></div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="role" class="form-label fw-semibold">
                                        <i class="bi bi-person-badge me-1"></i>Select Role
                                    </label>
                                    <select class="form-control" id="role" name="role" required>
                                        <option value="user" <?php echo (isset($_POST['role']) && $_POST['role'] == 'user') ? 'selected' : ''; ?>>
                                            User
                                        </option>
                                        <option value="editor" <?php echo (isset($_POST['role']) && $_POST['role'] == 'editor') ? 'selected' : ''; ?>>
                                            Editor
                                        </option>
                                        <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>
                                            Admin
                                        </option>
                                    </select>
                                    <div class="role-info" id="roleInfo">
                                        <span class="role-badge role-user">User:</span> Can view posts only
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-register text-white w-100 mb-4">
                                    <i class="bi bi-person-plus me-2"></i>Create Account
                                </button>

                                <!-- Divider -->
                                <div class="position-relative text-center my-4">
                                    <hr>
                                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-3 text-muted">
                                        OR
                                    </span>
                                </div>

                                <!-- Links -->
                                <div class="text-center">
                                    <p class="text-muted mb-2">
                                        Already have an account? 
                                        <a href="login.php" class="text-decoration-none fw-bold text-primary">
                                            Login here
                                        </a>
                                    </p>
                                    <p class="text-muted">
                                        <a href="index.php" class="text-decoration-none">
                                            <i class="bi bi-arrow-left me-1"></i>Back to Home
                                        </a>
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Role Information -->
                    <div class="card border-0 shadow-sm mt-4">
                        <div class="card-body">
                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-info-circle me-2 text-primary"></i>Role Permissions
                            </h6>
                            <div class="row">
                                <div class="col-md-4 text-center mb-3">
                                    <span class="role-badge role-user d-block mb-2">User</span>
                                    <small class="text-muted">View posts only</small>
                                </div>
                                <div class="col-md-4 text-center mb-3">
                                    <span class="role-badge role-editor d-block mb-2">Editor</span>
                                    <small class="text-muted">Create, edit, delete posts</small>
                                </div>
                                <div class="col-md-4 text-center mb-3">
                                    <span class="role-badge role-admin d-block mb-2">Admin</span>
                                    <small class="text-muted">Full system access</small>
                                </div>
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
                    <p class="mb-0">A simple and powerful blog management platform.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Blog Management System. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Client-side Validation -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('registerForm');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const username = document.getElementById('username');
            const roleSelect = document.getElementById('role');
            const roleInfo = document.getElementById('roleInfo');
            const lengthIcon = document.getElementById('lengthIcon');
            const passwordMatch = document.getElementById('passwordMatch');
            
            // Password validation
            password.addEventListener('input', function() {
                const isValid = this.value.length >= 8;
                
                if (this.value.length === 0) {
                    lengthIcon.className = 'bi bi-circle me-2';
                    lengthIcon.style.color = '';
                } else if (isValid) {
                    lengthIcon.className = 'bi bi-check-circle-fill me-2';
                    lengthIcon.style.color = 'green';
                } else {
                    lengthIcon.className = 'bi bi-x-circle-fill me-2';
                    lengthIcon.style.color = 'red';
                }
                
                // Check password match
                if (confirmPassword.value.length > 0) {
                    validatePasswordMatch();
                }
            });
            
            // Confirm password validation
            confirmPassword.addEventListener('input', validatePasswordMatch);
            
            // Username validation
            username.addEventListener('input', function() {
                const isValid = /^[a-zA-Z0-9_]+$/.test(this.value) && 
                               this.value.length >= 3 && 
                               this.value.length <= 50;
                
                if (this.value.length === 0) {
                    this.classList.remove('is-valid', 'is-invalid');
                } else if (isValid) {
                    this.classList.add('is-valid');
                    this.classList.remove('is-invalid');
                } else {
                    this.classList.add('is-invalid');
                    this.classList.remove('is-valid');
                }
            });
            
            // Role selection
            roleSelect.addEventListener('change', function() {
                const role = this.value;
                let badgeClass, badgeText, description;
                
                switch(role) {
                    case 'user':
                        badgeClass = 'role-user';
                        badgeText = 'User:';
                        description = 'Can view posts only';
                        break;
                    case 'editor':
                        badgeClass = 'role-editor';
                        badgeText = 'Editor:';
                        description = 'Can create, edit, and delete posts';
                        break;
                    case 'admin':
                        badgeClass = 'role-admin';
                        badgeText = 'Admin:';
                        description = 'Full system access';
                        break;
                }
                
                roleInfo.innerHTML = `<span class="role-badge ${badgeClass}">${badgeText}</span> ${description}`;
            });
            
            function validatePasswordMatch() {
                if (password.value === confirmPassword.value) {
                    passwordMatch.textContent = 'Passwords match';
                    passwordMatch.style.color = 'green';
                    confirmPassword.classList.add('is-valid');
                    confirmPassword.classList.remove('is-invalid');
                } else {
                    passwordMatch.textContent = 'Passwords do not match';
                    passwordMatch.style.color = 'red';
                    confirmPassword.classList.add('is-invalid');
                    confirmPassword.classList.remove('is-valid');
                }
            }
            
            // Form submission validation
            form.addEventListener('submit', function(e) {
                let isValid = true;
                let errorMessage = '';
                
                // Username validation
                if (!/^[a-zA-Z0-9_]+$/.test(username.value)) {
                    errorMessage += 'Username can only contain letters, numbers and underscores.\n';
                    isValid = false;
                }
                
                if (username.value.length < 3 || username.value.length > 50) {
                    errorMessage += 'Username must be between 3 and 50 characters.\n';
                    isValid = false;
                }
                
                // Password validation
                if (password.value.length < 8) {
                    errorMessage += 'Password must be at least 8 characters.\n';
                    isValid = false;
                }
                
                if (password.value !== confirmPassword.value) {
                    errorMessage += 'Passwords do not match.\n';
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert('Please fix the following errors:\n\n' + errorMessage);
                }
            });
        });
    </script>
</body>
</html>