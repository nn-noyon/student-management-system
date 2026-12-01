<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

// অ্যাডমিন হিসেবে লগইন করা না থাকলে লগইন পেজে পাঠাবে
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    set_flash('danger', 'অনুগ্রহ করে Admin অ্যাকাউন্ট দিয়ে লগইন করুন।');
    redirect('/auth/login.php');
}

$admin_id     = $_SESSION['user_id'];
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Student Management System</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="layout">
    <!-- বাম পাশের মেনু (Sidebar) -->
    <aside class="sidebar">
        <div class="sidebar-brand">🛡️ Admin Panel</div>
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">📊 Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/students.php" class="<?= $current_page === 'students.php' ? 'active' : '' ?>">👨‍🎓 Manage Students</a></li>
            <li><a href="<?= BASE_URL ?>/admin/courses.php" class="<?= $current_page === 'courses.php' ? 'active' : '' ?>">📚 Manage Courses</a></li>
            <li><a href="<?= BASE_URL ?>/admin/attendance.php" class="<?= $current_page === 'attendance.php' ? 'active' : '' ?>">📅 Take Attendance</a></li>
            <li><a href="<?= BASE_URL ?>/admin/results.php" class="<?= $current_page === 'results.php' ? 'active' : '' ?>">📝 Publish Results</a></li>
            <li><a href="<?= BASE_URL ?>/admin/notices.php" class="<?= $current_page === 'notices.php' ? 'active' : '' ?>">📢 Manage Notices</a></li>
            <li><a href="<?= BASE_URL ?>/auth/logout.php" style="color: #fca5a5;">🚪 Logout</a></li>
        </ul>
    </aside>

    <!-- ডান পাশের মূল অংশ -->
    <div class="main-content">
        <header class="topbar">
            <div>
                <strong>Admin Control Panel</strong>
                <span style="color: var(--muted); font-size: 13px; margin-left: 8px;">(Logged in as: <?= e($_SESSION['full_name']) ?>)</span>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </header>
        <div class="container">
            <?= display_flash() ?>