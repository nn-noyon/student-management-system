<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_header.php';

$courses = $pdo->query("SELECT * FROM courses ORDER BY course_code ASC")->fetchAll();
$selected_course = (int)($_GET['course_id'] ?? 0);
$selected_date   = $_GET['attendance_date'] ?? date('Y-m-d');

// অ্যাটেনডেন্স সেভ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    verify_csrf();
    $course_id = (int)$_POST['course_id'];
    $att_date  = $_POST['attendance_date'];
    $statuses  = $_POST['status'] ?? [];

    foreach ($statuses as $student_id => $status) {
        $student_id = (int)$student_id;
        $status     = ($status === 'Present') ? 'Present' : 'Absent';

        $check = $pdo->prepare("SELECT id FROM attendance WHERE student_id = ? AND course_id = ? AND attendance_date = ?");
        $check->execute([$student_id, $course_id, $att_date]);
        $existing = $check->fetch();

        if ($existing) {
            $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?")->execute([$status, $existing['id']]);
        } else {
            $pdo->prepare("INSERT INTO attendance (student_id, course_id, attendance_date, status) VALUES (?, ?, ?, ?)")
                ->execute([$student_id, $course_id, $att_date, $status]);
        }
    }

    set_flash('success', 'অ্যাটেনডেন্স সফলভাবে সংরক্ষণ করা হয়েছে!');
    redirect("/admin/attendance.php?course_id={$course_id}&attendance_date={$att_date}");
}

// নির্বাচিত কোর্সে এনরোল করা ছাত্রদের তালিকা আনা
$enrolledStudents = [];
if ($selected_course > 0) {
    $stmt = $pdo->prepare("
        SELECT s.id AS student_id, s.student_roll, u.full_name, a.status AS existing_status
        FROM enrollments e
        JOIN students s ON e.student_id = s.id
        JOIN users u ON s.user_id = u.id
        LEFT JOIN attendance a ON a.student_id = s.id AND a.course_id = e.course_id AND a.attendance_date = ?
        WHERE e.course_id = ?
        ORDER BY s.student_roll ASC
    ");
    $stmt->execute([$selected_date, $selected_course]);
    $enrolledStudents = $stmt->fetchAll();
}
?>

<div class="card">
    <h3 class="card-title">📅 Take Class Attendance</h3>
    <form method="GET" action="" style="display:flex; flex-wrap:wrap; gap:14px; align-items:end;">
        <div class="form-group" style="margin:0; min-width:250px;">
            <label>Select Course</label>
            <select name="course_id" class="form-control" required>
                <option value="">-- কোর্স নির্বাচন করুন --</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $selected_course === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= e($c['course_code']) ?> - <?= e($c['course_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin:0;">
            <label>Date</label>
            <input type="date" name="attendance_date" class="form-control" value="<?= e($selected_date) ?>" required>
        </div>

        <button type="submit" class="btn btn-primary">Load Students</button>
    </form>
</div>

<?php if ($selected_course > 0): ?>
    <div class="card">
        <h3 class="card-title">Student List (Date: <?= date('d M Y', strtotime($selected_date)) ?>)</h3>
        <?php if (empty($enrolledStudents)): ?>
            <p style="color: var(--muted);">এই কোর্সে এখনো কোনো ছাত্র এনরোল করেনি।</p>
        <?php else: ?>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="course_id" value="<?= $selected_course ?>">
                <input type="hidden" name="attendance_date" value="<?= e($selected_date) ?>">

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Student Roll</th>
                                <th>Full Name</th>
                                <th>Attendance Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolledStudents as $st): 
                                $currentStatus = $st['existing_status'] ?? 'Present';
                            ?>
                                <tr>
                                    <td><strong><?= e($st['student_roll']) ?></strong></td>
                                    <td><?= e($st['full_name']) ?></td>
                                    <td>
                                        <label style="margin-right:16px; cursor:pointer; color:var(--success); font-weight:600;">
                                            <input type="radio" name="status[<?= $st['student_id'] ?>]" value="Present" <?= $currentStatus === 'Present' ? 'checked' : '' ?>> Present
                                        </label>
                                        <label style="cursor:pointer; color:var(--danger); font-weight:600;">
                                            <input type="radio" name="status[<?= $st['student_id'] ?>]" value="Absent" <?= $currentStatus === 'Absent' ? 'checked' : '' ?>> Absent
                                        </label>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <button type="submit" name="save_attendance" class="btn btn-success" style="margin-top:16px;">Save Attendance</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_footer.php'; ?>