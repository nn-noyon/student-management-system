<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/mail.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

$email = $_SESSION['verify_email'] ?? '';

if (empty($email)) {
    set_flash('danger', 'প্রথমে রেজিস্ট্রেশন করুন অথবা লগইন করুন।');
    redirect('/auth/register.php');
}

// OTP যাচাই করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_btn'])) {
    verify_csrf();
    $otp_code = trim($_POST['otp_code'] ?? '');

    if (empty($otp_code)) {
        set_flash('danger', 'অনুগ্রহ করে ৬ ডিজিটের OTP কোডটি লিখুন!');
    } else {
        $stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE email = ? AND otp_code = ? AND purpose = 'verify_email' AND is_used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute([$email, $otp_code]);
        $otpRecord = $stmt->fetch();

        if ($otpRecord) {
            // OTP ব্যবহৃত হিসেবে চিহ্নিত করা এবং ইউজারকে ভেরিফাইড করা
            $pdo->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = ?")->execute([$otpRecord['id']]);
            $pdo->prepare("UPDATE users SET is_verified = 1 WHERE email = ?")->execute([$email]);

            // কনফার্মেশন ইমেইল পাঠানো
            $userStmt = $pdo->prepare("SELECT full_name FROM users WHERE email = ?");
            $userStmt->execute([$email]);
            $user = $userStmt->fetch();

            $subject = "Registration Confirmed - Student Management System";
            $body = "
                <div style='font-family: Arial, sans-serif; padding: 20px;'>
                    <h2 style='color: #16a34a;'>অভিনন্দন, " . e($user['full_name']) . "!</h2>
                    <p>আপনার ইমেইল ভেরিফিকেশন সফলভাবে সম্পন্ন হয়েছে। এখন আপনি আপনার ইমেইল ও পাসওয়ার্ড দিয়ে লগইন করতে পারবেন।</p>
                </div>
            ";
            send_email($email, $user['full_name'], $subject, $body);

            unset($_SESSION['verify_email']);
            set_flash('success', 'ইমেইল ভেরিফাই সম্পন্ন হয়েছে! এখন লগইন করুন।');
            redirect('/auth/login.php');
        } else {
            set_flash('danger', 'ভুল OTP কোড অথবা কোডটির মেয়াদ শেষ হয়ে গেছে!');
        }
    }
}

// নতুন করে OTP পাঠানো (Resend OTP)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend_btn'])) {
    verify_csrf();
    $userStmt = $pdo->prepare("SELECT full_name FROM users WHERE email = ?");
    $userStmt->execute([$email]);
    $user = $userStmt->fetch();

    if ($user) {
        $new_otp = (string)random_int(100000, 999999);
        $pdo->prepare("INSERT INTO otp_verifications (email, otp_code, purpose, expires_at) VALUES (?, ?, 'verify_email', DATE_ADD(NOW(), INTERVAL 10 MINUTE))")
            ->execute([$email, $new_otp]);

        $subject = "New Verification OTP - Student Management System";
        $body = "<p>আপনার নতুন ভেরিফিকেশন OTP কোড হলো: <h2>$new_otp</h2> (মেয়াদ ১০ মিনিট)</p>";

        if (send_email($email, $user['full_name'], $subject, $body)) {
            set_flash('success', 'আপনার ইমেইলে নতুন OTP কোড পাঠানো হয়েছে!');
        } else {
            set_flash('danger', 'ইমেইল পাঠানো যায়নি! SMTP সেটিংস চেক করুন।');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email OTP - SMS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Email Verification</h2>
                <p><strong><?= e($email) ?></strong> ঠিকানায় পাঠানো ৬ ডিজিটের কোডটি দিন</p>
            </div>

            <?= display_flash() ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>6-Digit OTP Code</label>
                    <input type="text" name="otp_code" class="form-control" maxlength="6" placeholder="123456" style="text-align:center; font-size:20px; letter-spacing:6px;" required>
                </div>

                <button type="submit" name="verify_btn" class="btn btn-success btn-block">Verify Account</button>
            </form>

            <form method="POST" action="" style="margin-top: 12px;">
                <?= csrf_field() ?>
                <button type="submit" name="resend_btn" class="btn btn-primary btn-block" style="background:#64748b;">Resend OTP</button>
            </form>
        </div>
    </div>
</body>
</html>