<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/mail.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $full_name    = trim($_POST['full_name'] ?? '');
    $student_roll = trim($_POST['student_roll'] ?? '');
    $department   = trim($_POST['department'] ?? '');
    $semester     = trim($_POST['semester'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    // ফর্ম ভ্যালিডেশন
    if (empty($full_name) || empty($student_roll) || empty($department) || empty($semester) || empty($email) || empty($password)) {
        set_flash('danger', 'সবগুলো ঘর পূরণ করা আবশ্যক!');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'সঠিক ইমেইল ঠিকানা দিন!');
    } elseif (strlen($password) < 6) {
        set_flash('danger', 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে!');
    } elseif ($password !== $confirm_pass) {
        set_flash('danger', 'পাসওয়ার্ড এবং কনফার্ম পাসওয়ার্ড মেলেনি!');
    } else {
        // ইমেইল বা রোল নম্বর আগে থেকে আছে কিনা চেক করা
        $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkEmail->execute([$email]);

        $checkRoll = $pdo->prepare("SELECT id FROM students WHERE student_roll = ?");
        $checkRoll->execute([$student_roll]);

        if ($checkEmail->fetch()) {
            set_flash('danger', 'এই ইমেইল দিয়ে আগেই অ্যাকাউন্ট খোলা হয়েছে!');
        } elseif ($checkRoll->fetch()) {
            set_flash('danger', 'এই রোল নম্বরটি আগেই নিবন্ধিত আছে!');
        } else {
            try {
                $pdo->beginTransaction();

                // ১. users টেবিলে তথ্য সেভ করা
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmtUser = $pdo->prepare("INSERT INTO users (full_name, email, password, role, status, is_verified) VALUES (?, ?, ?, 'student', 'active', 0)");
                $stmtUser->execute([$full_name, $email, $hashed_password]);
                $user_id = $pdo->lastInsertId();

                // ২. students টেবিলে তথ্য সেভ করা
                $stmtStudent = $pdo->prepare("INSERT INTO students (user_id, student_roll, department, semester) VALUES (?, ?, ?, ?)");
                $stmtStudent->execute([$user_id, $student_roll, $department, $semester]);

                // ৩. ৬ ডিজিটের OTP তৈরি ও ডাটাবেসে সেভ করা (মেয়াদ ১০ মিনিট)
                $otp = (string)random_int(100000, 999999);
                $stmtOtp = $pdo->prepare("INSERT INTO otp_verifications (email, otp_code, purpose, expires_at) VALUES (?, ?, 'verify_email', DATE_ADD(NOW(), INTERVAL 10 MINUTE))");
                $stmtOtp->execute([$email, $otp]);

                $pdo->commit();

                // ৪. SMTP দিয়ে ইমেইলে OTP পাঠানো
                $subject = "Email Verification OTP - Student Management System";
                $body = "
                    <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                        <h2 style='color: #2563eb;'>স্বাগতম, " . e($full_name) . "!</h2>
                        <p>আপনার স্টুডেন্ট অ্যাকাউন্ট ভেরিফাই করতে নিচের ৬ ডিজিটের OTP কোডটি ব্যবহার করুন:</p>
                        <h1 style='background: #f1f5f9; padding: 12px 20px; display: inline-block; letter-spacing: 5px; color: #0f172a;'>$otp</h1>
                        <p>এই কোডটির মেয়াদ ১০ মিনিট পর্যন্ত থাকবে।</p>
                    </div>
                ";

                $_SESSION['verify_email'] = $email;

                if (send_email($email, $full_name, $subject, $body)) {
                    set_flash('success', 'রেজিস্ট্রেশন সফল হয়েছে! আপনার ইমেইলে একটি ৬ ডিজিটের OTP কোড পাঠানো হয়েছে।');
                } else {
                    set_flash('danger', 'অ্যাকাউন্ট তৈরি হয়েছে, কিন্তু ইমেইল পাঠানো যায়নি! config/mail.php-এর Gmail ও App Password চেক করুন।');
                }

                redirect('/auth/verify_otp.php');

            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash('danger', 'কোনো একটি সমস্যা হয়েছে: ' . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - SMS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Student Registration</h2>
                <p>নতুন স্টুডেন্ট অ্যাকাউন্ট তৈরি করুন</p>
            </div>

            <?= display_flash() ?>

            <form method="POST" action="">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Full Name (পূর্ণ নাম)</label>
                    <input type="text" name="full_name" class="form-control" placeholder="যেমন: Rakib Hasan" value="<?= e($_POST['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Student Roll / ID</label>
                    <input type="text" name="student_roll" class="form-control" placeholder="যেমন: CSE-2026-001" value="<?= e($_POST['student_roll'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <select name="department" class="form-control" required>
                        <option value="">-- ডিপার্টমেন্ট নির্বাচন করুন --</option>
                        <option value="CSE">CSE (Computer Science & Engineering)</option>
                        <option value="EEE">EEE (Electrical & Electronic Engineering)</option>
                        <option value="BBA">BBA (Business Administration)</option>
                        <option value="English">English</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Semester</label>
                    <select name="semester" class="form-control" required>
                        <option value="">-- সেমিস্টার নির্বাচন করুন --</option>
                        <option value="1st Semester">1st Semester</option>
                        <option value="2nd Semester">2nd Semester</option>
                        <option value="3rd Semester">3rd Semester</option>
                        <option value="4th Semester">4th Semester</option>
                        <option value="5th Semester">5th Semester</option>
                        <option value="6th Semester">6th Semester</option>
                        <option value="7th Semester">7th Semester</option>
                        <option value="8th Semester">8th Semester</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="example@gmail.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Password (কমপক্ষে ৬ অক্ষর)</label>
                    <input type="password" name="password" class="form-control" placeholder="**" required>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="**" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Register & Send OTP</button>
            </form>

            <div class="auth-links">
                আগে থেকেই অ্যাকাউন্ট আছে? <a href="<?= BASE_URL ?>/auth/login.php">Login করুন</a>
            </div>
        </div>
    </div>
</body>
</html>