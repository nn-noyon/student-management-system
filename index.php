<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        redirect('/admin/dashboard.php');
    } else {
        redirect('/student/dashboard.php');
    }
} else {
    redirect('/auth/login.php');
}
?>