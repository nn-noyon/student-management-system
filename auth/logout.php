<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/functions.php';

$_SESSION = [];
session_destroy();

session_start();
set_flash('success', 'আপনি সফলভাবে লগআউট করেছেন!');
redirect('/auth/login.php');
?>