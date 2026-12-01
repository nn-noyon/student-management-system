<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/mail.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'সঠিক ইমেইল ঠিকানা দিন!');
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            set_flash('danger', 'এই ইমেইলে কোনো অ্যাকাউন্ট খুঁজে পাওয়া যায়নি!');
        } else {
            $otp = (string)random_int(100000, 999999);
            $pdo->prepare("INSERT INTO otp_verifications (email, otp_code, purpose, expires_at) VALUES (?, ?, 'reset_password', DATE_ADD(NOW(), INTERVAL 10 MINUTE))")
                ->execute([$email, $otp]);

            $subject = "Password Reset OTP - Student Management System";
            $body = "
                <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                    <h2 style='color: #2563eb;'>পাসওয়ার্ড রিসেট অনুরোধ</h2>
                    <p>হ্যালো " . e($user['full_name']) . ", আপনার পাসওয়ার্ড রিসেট করার ৬ ডিজিটের OTP কোড হলো:</p>
                    <h1 style='background: #f1f5f9; padding: 12px 20px; display: inline-block; letter-spacing: 5px;'>$otp</h1>
                    <p>এই কোডটির মেয়াদ ১০ মিনিট।</p>
                </div>
            ";

            $_SESSION['reset_email'] = $email;

            if (send_email($email, $user['full_name'], $subject, $body)) {
                set_flash('success', 'আপনার ইমেইলে পাসওয়ার্ড রিসেট OTP পাঠানো হয়েছে!');
                redirect('/auth/reset_password.php');
            } else {
                set_flash('danger', 'ইমেইল পাঠানো যায়নি! ইন্টারনেট ও SMTP সেটিংস চেক করুন।');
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
    <title>Forgot Password - SMS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Forgot Password</h2>
                <p>আপনার নিবন্ধিত ইমেইল ঠিকানাটি দিন</p>
            </div>

            <?= display_flash() ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Send Reset OTP</button>
            </form>

            <div class="auth-links">
                <a href="<?= BASE_URL ?>/auth/login.php">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>