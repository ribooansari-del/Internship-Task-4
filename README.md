# Blog Management System : Security Enhancements
This project is created as part of my Task 4 of Web Development Internship at ApexPlanet Software Pvt Ltd.
This project implements comprehensive security enhancements to the Blog System, focusing on preventing common web vulnerabilities and implementing robust user management features.

## Tools Used:
- XAMPP (Apache, MySQL)
- PHP
- HTML
- CSS
- Notepad
- PHPMyAdmin
- GitHub

## 📁 Project Structure
- db.php : Database Connection
- admin.php : Admin Panel
- index.php : Homepage - displays all posts
- register.php : User registration
- login.php : User login
- logout.php : Logout and session destroy
- dashboard.php : User dashboard after login
- create.php : Create new post
- edit.php : Edit existing post
- delete.php : Delete post
- style.css : Main stylesheet
- README.md : Project documentation
- uploads/ : Folder for uploaded files

## 🌟 Features:

### 1. Prepared Statements (SQL Injection Protection)
- All database queries now use PDO prepared statements
- Parameterized queries for dynamic data insertion
- Prevention of SQL injection attacks across all user inputs

### 2. Form Validation
#### Server-Side Validation:
- Input sanitization using htmlspecialchars()
- Required field validation
- Data type and format validation
- Email format verification
- Password strength requirements
- CSRF token protection for all forms
- File upload validation (type, size)
#### Client-Side Validation:
- Required field validation
- Email format validation
- Password confirmation matching
- File type and size restrictions
- Real-time feedback for users

### 3. User Roles and Permissions
#### Role System:
- Admin: Full system access (manage users, posts, settings)
- Editor: Create, edit, and delete own posts
- User: Read-only access (view posts, comment if implemented)
#### Access Control Features:
- Role-based middleware for route protection
- Permission checking functions
- Dynamic UI based on user role
- Admin panel with user management
- Self-role change prevention (admins cannot modify their own roles)