<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_header.php';

// কোর্সে এনরোল করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_course_id'])) {
    verify_csrf();
    $course_id = (int)$_POST['enroll_course_id'];

    $check = $pdo->prepare("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?");
    $check->execute([$student_id, $course_id]);

    if ($check->fetch()) {
        set_flash('danger', 'আপনি এই কোর্সে আগেই এনরোল করেছেন!');
    } else {
        $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
        $stmt->execute([$student_id, $course_id]);
        set_flash('success', 'কোর্স এনরোলমেন্ট সফল হয়েছে!');
    }
    redirect('/student/courses.php');
}

// ছাত্রের এনরোল করা কোর্সগুলো
$enrolledStmt = $pdo->prepare("
    SELECT c.*, e.enrolled_at 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    WHERE e.student_id = ? 
    ORDER BY c.course_code ASC
");
$enrolledStmt->execute([$student_id]);
$enrolledCourses = $enrolledStmt->fetchAll();
$enrolledIds = array_column($enrolledCourses, 'id');

// সকল উপলব্ধ কোর্স
$allCourses = $pdo->query("SELECT * FROM courses ORDER BY department, course_code ASC")->fetchAll();
?>

<div class="card">
    <h3 class="card-title">✅ My Enrolled Courses (আমার গৃহীত কোর্সসমূহ)</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Department</th>
                    <th>Credit</th>
                    <th>Enrolled Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($enrolledCourses)): ?>
                    <tr><td colspan="5" style="text-align:center; color: var(--muted);">আপনি এখনো কোনো কোর্সে এনরোল করেননি। নিচের তালিকা থেকে কোর্স নিন।</td></tr>
                <?php else: ?>
                    <?php foreach ($enrolledCourses as $c): ?>
                        <tr>
                            <td><strong><?= e($c['course_code']) ?></strong></td>
                            <td><?= e($c['course_name']) ?></td>
                            <td><?= e($c['department']) ?></td>
                            <td><?= e($c['credit']) ?></td>
                            <td><?= date('d M Y', strtotime($c['enrolled_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h3 class="card-title">📚 Available Courses (নতুন কোর্স এনরোল করুন)</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Department</th>
                    <th>Credit</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allCourses as $course): ?>
                    <tr>
                        <td><strong><?= e($course['course_code']) ?></strong></td>
                        <td><?= e($course['course_name']) ?></td>
                        <td><?= e($course['department']) ?></td>
                        <td><?= e($course['credit']) ?></td>
                        <td>
                            <?php if (in_array($course['id'], $enrolledIds)): ?>
                                <span class="badge badge-success">Enrolled</span>
                            <?php else: ?>
                                <form method="POST" action="" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="enroll_course_id" value="<?= $course['id'] ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Enroll Now</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_footer.php'; ?>