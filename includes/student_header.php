<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

// লগইন না করা থাকলে বা স্টুডেন্ট না হলে লগইন পেজে পাঠাবে
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    set_flash('danger', 'অনুগ্রহ করে স্টুডেন্ট অ্যাকাউন্ট দিয়ে লগইন করুন।');
    redirect('/auth/login.php');
}

$user_id = $_SESSION['user_id'];

// ইউজার ও স্টুডেন্টের তথ্য ডাটাবেস থেকে আনা
$stmt = $pdo->prepare("
    SELECT u.full_name, u.email, s.* 
    FROM users u 
    JOIN students s ON u.id = s.user_id 
    WHERE u.id = ? LIMIT 1
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student profile not found!");
}

$student_id   = $student['id'];
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - SMS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="layout">
    <!-- বাম পাশের মেনু (Sidebar) -->
    <aside class="sidebar">
        <div class="sidebar-brand">🎓 Student Portal</div>
        <ul class="sidebar-menu">
            <li><a href="<?= BASE_URL ?>/student/dashboard.php" class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">📊 Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/student/courses.php" class="<?= $current_page === 'courses.php' ? 'active' : '' ?>">📚 My Courses</a></li>
            <li><a href="<?= BASE_URL ?>/student/results.php" class="<?= $current_page === 'results.php' ? 'active' : '' ?>">📝 Exam Results</a></li>
            <li><a href="<?= BASE_URL ?>/student/attendance.php" class="<?= $current_page === 'attendance.php' ? 'active' : '' ?>">📅 Attendance</a></li>
            <li><a href="<?= BASE_URL ?>/student/profile.php" class="<?= $current_page === 'profile.php' ? 'active' : '' ?>">👤 My Profile</a></li>
            <li><a href="<?= BASE_URL ?>/auth/logout.php" style="color: #fca5a5;">🚪 Logout</a></li>
        </ul>
    </aside>

    <!-- ডান পাশের মূল অংশ -->
    <div class="main-content">
        <header class="topbar">
            <div>
                <strong>স্বাগতম, <?= e($student['full_name']) ?></strong>
                <span style="color: var(--muted); font-size: 13px; margin-left: 8px;">(Roll: <?= e($student['student_roll']) ?> | <?= e($student['department']) ?>)</span>
            </div>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-danger btn-sm">Logout</a>
        </header>
        <div class="container">
            <?= display_flash() ?>