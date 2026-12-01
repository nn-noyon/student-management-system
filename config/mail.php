<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/vendor/PHPMailer/src/Exception.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/vendor/PHPMailer/src/PHPMailer.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/vendor/PHPMailer/src/SMTP.php';

function send_email($to_email, $to_name, $subject, $html_body) {
    $mail = new PHPMailer(true);

    // নিচের ২টি লাইনে তোমার নিজের Gmail এবং ১৬ অক্ষরের App Password বসাও
    $sender_email = 'mdnoyonk1626@gmail.com';  // তোমার জিমেইল ঠিকানা
    $app_password = 'your_16_digit_app_password';        // তোমার ১৬ অক্ষরের App Password বসাও

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $sender_email;
        $mail->Password   = str_replace(' ', '', $app_password);
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // XAMPP-এ লোকাল SSL এরর এড়ানোর জন্য
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        $mail->setFrom($sender_email, 'Student Management System');
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>