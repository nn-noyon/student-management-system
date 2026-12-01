<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_header.php';

// ১. মোট এনরোল করা কোর্স সংখ্যা
$stmtCourse = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ?");
$stmtCourse->execute([$student_id]);
$total_courses = $stmtCourse->fetchColumn();

// ২. উপস্থিতির হার (Attendance %)
$stmtAtt = $pdo->prepare("
    SELECT 
        COUNT(*) AS total_classes,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_classes
    FROM attendance WHERE student_id = ?
");
$stmtAtt->execute([$student_id]);
$attData = $stmtAtt->fetch();
$attendance_rate = ($attData['total_classes'] > 0) 
    ? round(($attData['present_classes'] / $attData['total_classes']) * 100, 1) 
    : 0;

// ৩. CGPA হিসাব করা
$stmtGpa = $pdo->prepare("
    SELECT SUM(r.gpa * c.credit) AS weighted_gpa, SUM(c.credit) AS total_credit
    FROM results r
    JOIN courses c ON r.course_id = c.id
    WHERE r.student_id = ?
");
$stmtGpa->execute([$student_id]);
$gpaData = $stmtGpa->fetch();
$cgpa = ($gpaData['total_credit'] > 0) 
    ? number_format($gpaData['weighted_gpa'] / $gpaData['total_credit'], 2) 
    : '0.00';

// ৪. সর্বশেষ নোটিশগুলো আনা
$notices = $pdo->query("SELECT * FROM notices ORDER BY id DESC LIMIT 5")->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card">
        <h4>Enrolled Courses</h4>
        <div class="number"><?= $total_courses ?></div>
    </div>
    <div class="stat-card">
        <h4>Attendance Rate</h4>
        <div class="number"><?= $attendance_rate ?>%</div>
    </div>
    <div class="stat-card">
        <h4>Current CGPA</h4>
        <div class="number"><?= $cgpa ?></div>
    </div>
    <div class="stat-card">
        <h4>Current Semester</h4>
        <div class="number" style="font-size: 20px; padding-top: 6px;"><?= e($student['semester']) ?></div>
    </div>
</div>

<div class="card">
    <h3 class="card-title">📢 Notice Board (সর্বশেষ নোটিশসমূহ)</h3>
    <?php if (empty($notices)): ?>
        <p style="color: var(--muted);">এখনো কোনো নোটিশ প্রকাশ করা হয়নি।</p>
    <?php else: ?>
        <?php foreach ($notices as $notice): ?>
            <div style="padding: 14px 0; border-bottom: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                    <strong style="color: var(--primary);"><?= e($notice['title']) ?></strong>
                    <small style="color: var(--muted);"><?= date('d M Y, h:i A', strtotime($notice['created_at'])) ?></small>
                </div>
                <p style="font-size: 14px; color: var(--text);"><?= nl2br(e($notice['message'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_footer.php'; ?>