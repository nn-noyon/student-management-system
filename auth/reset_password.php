<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

$email = $_SESSION['reset_email'] ?? '';

if (empty($email)) {
    set_flash('danger', 'প্রথমে আপনার ইমেইল দিয়ে OTP অনুরোধ করুন।');
    redirect('/auth/forgot_password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $otp_code     = trim($_POST['otp_code'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (empty($otp_code) || empty($new_password)) {
        set_flash('danger', 'সবগুলো ঘর পূরণ করুন!');
    } elseif (strlen($new_password) < 6) {
        set_flash('danger', 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে!');
    } elseif ($new_password !== $confirm_pass) {
        set_flash('danger', 'পাসওয়ার্ড দুটি মেলেনি!');
    } else {
        $stmt = $pdo->prepare("SELECT * FROM otp_verifications WHERE email = ? AND otp_code = ? AND purpose = 'reset_password' AND is_used = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
        $stmt->execute([$email, $otp_code]);
        $otpRecord = $stmt->fetch();

        if ($otpRecord) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE otp_verifications SET is_used = 1 WHERE id = ?")->execute([$otpRecord['id']]);
            $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hashed, $email]);

            unset($_SESSION['reset_email']);
            set_flash('success', 'পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে! এখন নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
            redirect('/auth/login.php');
        } else {
            set_flash('danger', 'ভুল OTP কোড অথবা কোডটির মেয়াদ শেষ হয়ে গেছে!');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - SMS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-header">
                <h2>Reset Password</h2>
                <p><strong><?= e($email) ?></strong>-এ পাঠানো OTP ও নতুন পাসওয়ার্ড দিন</p>
            </div>

            <?= display_flash() ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>6-Digit OTP Code</label>
                    <input type="text" name="otp_code" class="form-control" maxlength="6" placeholder="123456" required>
                </div>

                <div class="form-group">
                    <label>New Password (কমপক্ষে ৬ অক্ষর)</label>
                    <input type="password" name="new_password" class="form-control" placeholder="**" required>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="**" required>
                </div>

                <button type="submit" class="btn btn-success btn-block">Reset Password</button>
            </form>
        </div>
    </div>
</body>
</html>