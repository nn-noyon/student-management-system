<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_header.php';

// নতুন কোর্স যোগ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    verify_csrf();
    $course_code = strtoupper(trim($_POST['course_code'] ?? ''));
    $course_name = trim($_POST['course_name'] ?? '');
    $department  = trim($_POST['department'] ?? '');
    $credit      = (float)($_POST['credit'] ?? 3.0);

    if (empty($course_code) || empty($course_name) || empty($department)) {
        set_flash('danger', 'সবগুলো ঘর পূরণ করা আবশ্যক!');
    } else {
        $check = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
        $check->execute([$course_code]);

        if ($check->fetch()) {
            set_flash('danger', 'এই কোর্স কোডটি আগেই যোগ করা হয়েছে!');
        } else {
            $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, department, credit) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_code, $course_name, $department, $credit]);
            set_flash('success', 'নতুন কোর্স সফলভাবে যোগ করা হয়েছে!');
            redirect('/admin/courses.php');
        }
    }
}

// কোর্স ডিলিট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_course_id'])) {
    verify_csrf();
    $del_id = (int)$_POST['delete_course_id'];
    $pdo->prepare("DELETE FROM courses WHERE id = ?")->execute([$del_id]);
    set_flash('success', 'কোর্সটি মুছে ফেলা হয়েছে।');
    redirect('/admin/courses.php');
}

$courses = $pdo->query("SELECT * FROM courses ORDER BY department, course_code ASC")->fetchAll();
?>

<div class="card">
    <h3 class="card-title">➕ Add New Course</h3>
    <form method="POST" action="" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap:14px; align-items:end;">
        <?= csrf_field() ?>
        <div class="form-group" style="margin:0;">
            <label>Course Code</label>
            <input type="text" name="course_code" class="form-control" placeholder="যেমন: CSE-301" required>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Course Name</label>
            <input type="text" name="course_name" class="form-control" placeholder="যেমন: Database Management" required>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Department</label>
            <select name="department" class="form-control" required>
                <option value="CSE">CSE</option>
                <option value="EEE">EEE</option>
                <option value="BBA">BBA</option>
                <option value="English">English</option>
            </select>
        </div>
        <div class="form-group" style="margin:0;">
            <label>Credit</label>
            <input type="number" step="0.5" name="credit" class="form-control" value="3.0" required>
        </div>
        <button type="submit" name="add_course" class="btn btn-primary">Add Course</button>
    </form>
</div>

<div class="card">
    <h3 class="card-title">📚 All Courses (<?= count($courses) ?>)</h3>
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
                <?php if (empty($courses)): ?>
                    <tr><td colspan="5" style="text-align:center; color: var(--muted);">এখনো কোনো কোর্স যোগ করা হয়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                        <tr>
                            <td><strong><?= e($c['course_code']) ?></strong></td>
                            <td><?= e($c['course_name']) ?></td>
                            <td><?= e($c['department']) ?></td>
                            <td><?= e($c['credit']) ?></td>
                            <td>
                                <form method="POST" action="" onsubmit="return confirm('এই কোর্সটি ডিলিট করতে চান?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_course_id" value="<?= $c['id'] ?>">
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