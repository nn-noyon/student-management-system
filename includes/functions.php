<?php
// সেশন শুরু করা
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// প্রজেক্টের মেইন URL
define('BASE_URL', '/student_management');

// XSS অ্যাটাক থেকে বাঁচার জন্য নিরাপদ আউটপুট ফাংশন
function e($string) {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

// CSRF টোকেন তৈরি করা (ফর্ম সিকিউরিটির জন্য)
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// ফর্মের ভেতরে হিডেন CSRF ইনপুট ফিল্ড বসানো
function csrf_field() {
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

// ফর্ম সাবমিট হলে CSRF টোকেন যাচাই করা
function verify_csrf() {
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Invalid CSRF Token! Security check failed.');
    }
}

// সাকসেস বা এরর মেসেজ সেট করা
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // 'success' অথবা 'danger'
        'message' => $message
    ];
}

// মেসেজ স্ক্রিনে দেখানো
function display_flash() {
    if (!empty($_SESSION['flash'])) {
        $type = e($_SESSION['flash']['type']);
        $message = e($_SESSION['flash']['message']);
        unset($_SESSION['flash']);
        return "<div class='alert alert-{$type}'>{$message}</div>";
    }
    return '';
}

// অন্য পেজে পাঠানোর ফাংশন
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

// মার্কস অনুযায়ী গ্রেড ও GPA বের করার ফাংশন
function calculate_grade($marks) {
    if ($marks >= 80) return ['grade' => 'A+', 'gpa' => 4.00];
    if ($marks >= 75) return ['grade' => 'A',  'gpa' => 3.75];
    if ($marks >= 70) return ['grade' => 'A-', 'gpa' => 3.50];
    if ($marks >= 65) return ['grade' => 'B+', 'gpa' => 3.25];
    if ($marks >= 60) return ['grade' => 'B',  'gpa' => 3.00];
    if ($marks >= 55) return ['grade' => 'B-', 'gpa' => 2.75];
    if ($marks >= 50) return ['grade' => 'C+', 'gpa' => 2.50];
    if ($marks >= 45) return ['grade' => 'C',  'gpa' => 2.25];
    if ($marks >= 40) return ['grade' => 'D',  'gpa' => 2.00];
    return ['grade' => 'F', 'gpa' => 0.00];
}
?>