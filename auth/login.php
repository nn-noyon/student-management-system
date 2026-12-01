<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

// আগে থেকেই লগইন করা থাকলে ড্যাশবোর্ডে পাঠাবে
if (!empty($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        redirect('/admin/dashboard.php');
    } else {
        redirect('/student/dashboard.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        set_flash('danger', 'ইমেইল এবং পাসওয়ার্ড দুটিই লিখুন!');
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'blocked') {
                set_flash('danger', 'আপনার অ্যাকাউন্টটি ব্লক করা হয়েছে! অ্যাডমিনের সাথে যোগাযোগ করুন।');
            } elseif ((int)$user['is_verified'] === 0) {
                $_SESSION['verify_email'] = $user['email'];
                set_flash('danger', 'আপনার ইমেইল এখনো ভেরিফাই করা হয়নি! আগে OTP দিয়ে ভেরিফাই করুন।');
                redirect('/auth/verify_otp.php');
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email']     = $user['email'];
                $_SESSION['role']      = $user['role'];

                if ($user['role'] === 'admin') {
                    redirect('/admin/dashboard.php');
                } else {
                    redirect('/student/dashboard.php');
                }
            }
        } else {
            set_flash('danger', 'ভুল ইমেইল অথবা পাসওয়ার্ড দিয়েছেন!');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Student Management System</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Welcome Back</h2>
                <p>আপনার অ্যাকাউন্টে লগইন করুন</p>
            </div>

            <?= display_flash() ?>

            <form method="POST" action="">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="example@gmail.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="**" required>
                </div>

                <div style="text-align: right; margin-bottom: 15px; font-size: 13px;">
                    <a href="<?= BASE_URL ?>/auth/forgot_password.php" style="color: var(--primary); text-decoration: none;">Forgot Password?</a>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>

            <div class="auth-links">
                নতুন স্টুডেন্ট? <a href="<?= BASE_URL ?>/auth/register.php">Register করুন</a>
            </div>
        </div>
    </div>
</body>
</html>