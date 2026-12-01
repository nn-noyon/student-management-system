<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/config/mail.php';

// রেজাল্ট সেভ বা আপডেট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_result'])) {
    verify_csrf();
    $student_id = (int)($_POST['student_id'] ?? 0);
    $course_id  = (int)($_POST['course_id'] ?? 0);
    $marks      = (float)($_POST['marks'] ?? -1);

    if ($student_id <= 0 || $course_id <= 0 || $marks < 0 || $marks > 100) {
        set_flash('danger', 'সঠিক ছাত্র, কোর্স এবং ০ থেকে ১০০-এর মধ্যে মার্কস দিন!');
    } else {
        $gradeInfo = calculate_grade($marks);
        $grade     = $gradeInfo['grade'];
        $gpa       = $gradeInfo['gpa'];

        $check = $pdo->prepare("SELECT id FROM results WHERE student_id = ? AND course_id = ?");
        $check->execute([$student_id, $course_id]);
        $existing = $check->fetch();

        if ($existing) {
            $pdo->prepare("UPDATE results SET marks = ?, grade = ?, gpa = ? WHERE id = ?")
                ->execute([$marks, $grade, $gpa, $existing['id']]);
        } else {
            $pdo->prepare("INSERT INTO results (student_id, course_id, marks, grade, gpa) VALUES (?, ?, ?, ?, ?)")
                ->execute([$student_id, $course_id, $marks, $grade, $gpa]);
        }

        // ছাত্রের ইমেইলে রেজাল্ট নোটিফিকেশন পাঠানো
        $infoStmt = $pdo->prepare("
            SELECT u.full_name, u.email, c.course_code, c.course_name
            FROM students s
            JOIN users u ON s.user_id = u.id
            JOIN courses c ON c.id = ?
            WHERE s.id = ?
        ");
        $infoStmt->execute([$course_id, $student_id]);
        $info = $infoStmt->fetch();

        if ($info) {
            $subject = "Exam Result Published: " . $info['course_code'];
            $body = "
                <div style='font-family: Arial, sans-serif; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
                    <h2 style='color: #2563eb;'>Exam Result Published</h2>
                    <p>প্রিয় <strong>" . e($info['full_name']) . "</strong>,</p>
                    <p>আপনার <strong>" . e($info['course_code']) . " (" . e($info['course_name']) . ")</strong> কোর্সের ফলাফল প্রকাশিত হয়েছে:</p>
                    <ul>
                        <li><strong>Marks:</strong> {$marks}</li>
                        <li><strong>Grade:</strong> {$grade}</li>
                        <li><strong>GPA:</strong> " . number_format($gpa, 2) . "</li>
                    </ul>
                    <p>বিস্তারিত দেখতে Student Portal-এ লগইন করুন।</p>
                </div>
            ";
            send_email($info['email'], $info['full_name'], $subject, $body);
        }

        set_flash('success', "রেজাল্ট সংরক্ষণ করা হয়েছে (Grade: {$grade}, GPA: {$gpa}) এবং ছাত্রকে ইমেইল পাঠানো হয়েছে!");
        redirect('/admin/results.php');
    }
}

// রেজাল্ট ডিলিট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_result_id'])) {
    verify_csrf();
    $del_id = (int)$_POST['delete_result_id'];
    $pdo->prepare("DELETE FROM results WHERE id = ?")->execute([$del_id]);
    set_flash('success', 'রেজাল্ট মুছে ফেলা হয়েছে।');
    redirect('/admin/results.php');
}

$students = $pdo->query("
    SELECT s.id, s.student_roll, u.full_name 
    FROM students s JOIN users u ON s.user_id = u.id 
    ORDER BY s.student_roll ASC
")->fetchAll();

$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code ASC")->fetchAll();

$allResults = $pdo->query("
    SELECT r.*, s.student_roll, u.full_name, c.course_code, c.course_name
    FROM results r
    JOIN students s ON r.student_id = s.id
    JOIN users u ON s.user_id = u.id
    JOIN courses c ON r.course_id = c.id
    ORDER BY r.id DESC
")->fetchAll();
?>

<div class="card">
    <h3 class="card-title">📝 Publish / Update Student Result</h3>
    <form method="POST" action="" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:14px; align-items:end;">
        <?= csrf_field() ?>
        <div class="form-group" style="margin:0;">
            <label>Select Student</label>
            <select name="student_id" class="form-control" required>
                <option value="">-- ছাত্র নির্বাচন করুন --</option>
                <?php foreach ($students as $st): ?>
                    <option value="<?= $st['id'] ?>"><?= e($st['student_roll']) ?> - <?= e($st['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <label>Select Course</label>
            <select name="course_id" class="form-control" required>
                <option value="">-- কোর্স নির্বাচন করুন --</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['course_code']) ?> - <?= e($c['course_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <label>Marks (0 - 100)</label>
            <input type="number" step="0.01" min="0" max="100" name="marks" class="form-control" placeholder="যেমন: 85" required>
        </div>

        <button type="submit" name="save_result" class="btn btn-success">Publish Result</button>
    </form>
</div>

<div class="card">
    <h3 class="card-title">📋 Published Results</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Roll</th>
                    <th>Student Name</th>
                    <th>Course</th>
                    <th>Marks</th>
                    <th>Grade</th>
                    <th>GPA</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allResults)): ?>
                    <tr><td colspan="7" style="text-align:center; color: var(--muted);">এখনো কোনো রেজাল্ট প্রকাশ করা হয়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($allResults as $row): ?>
                        <tr>
                            <td><strong><?= e($row['student_roll']) ?></strong></td>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= e($row['course_code']) ?> - <?= e($row['course_name']) ?></td>
                            <td><?= e($row['marks']) ?></td>
                            <td>
                                <span class="badge <?= $row['grade'] === 'F' ? 'badge-danger' : 'badge-success' ?>">
                                    <?= e($row['grade']) ?>
                                </span>
                            </td>
                            <td><strong><?= number_format($row['gpa'], 2) ?></strong></td>
                            <td>
                                <form method="POST" action="" onsubmit="return confirm('এই রেজাল্টটি ডিলিট করতে চান?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_result_id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_footer.php'; ?>