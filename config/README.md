# 🎓 Student Management System (Core PHP & MySQL)

A complete, role-based *Student Management System* built with Core PHP (PDO), MySQL, HTML5, CSS3, and PHPMailer.

## ✨ Key Features
- *Secure Authentication:* Student registration with 6-digit Email OTP verification, secure login (password_hash), and OTP-based password reset.
- *Student Portal:*
  - Dashboard overview (Enrolled courses, Attendance percentage, Live CGPA, and Notice board).
  - Self-service Course Enrollment.
  - Academic Result sheet with automated Grade & CGPA calculation.
  - Class Attendance tracker & Profile management with photo upload.
- *Admin Control Panel:*
  - System statistics overview.
  - Manage Students (Search, Block/Unblock, Delete).
  - Manage Courses (Add/Delete courses by department & credit).
  - Take daily Class Attendance.
  - Publish Exam Results (Auto-calculates Grade/GPA and sends email notification to students).
  - Publish & manage Notice Board announcements.

## 🛠️ Tech Stack
- *Backend:* Core PHP 8+ (PDO Prepared Statements)
- *Database:* MySQL
- *Frontend:* HTML5, Custom Responsive CSS3
- *Email Service:* PHPMailer (SMTP)

## ⚙️ Installation & Setup
1. Clone or download this repository into C:\xampp\htdocs\student_management\.
2. Start *Apache* and *MySQL* in XAMPP Control Panel.
3. Open http://localhost/phpmyadmin, create a database named student_management, and import student_management.sql.
4. Configure your Gmail & App Password inside config/mail.php.
5. Visit http://localhost/student_management/ in your browser.

## 🔑 Default Admin Credentials
- *Email:* admin@gmail.com
- *Password:* password