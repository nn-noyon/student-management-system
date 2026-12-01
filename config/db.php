<?php
// ডাটাবেস কানেকশন সেটিংস
$host = 'localhost';
$dbname = 'student_management';
$username = 'root';
$password = '';

try {
    // PDO ব্যবহার করে নিরাপদ ডাটাবেস কানেকশন
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>