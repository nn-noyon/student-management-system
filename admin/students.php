<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_header.php';

// স্ট্যাটাস পরিবর্তন (Active / Blocked)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
    verify_csrf();
    $target_id  = (int)$_POST['toggle_user_id'];
    $new_status = ($_POST['current_status'] === 'active') ? 'blocked' : 'active';

    $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'student'")->execute([$new_status, $target_id]);
    set_flash('success', 'ছাত্রের অ্যাকাউন্ট স্ট্যাটাস পরিবর্তন করা হয়েছে!');
    redirect('/admin/students.php');
}

// ছাত্র ডিলিট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    verify_csrf();
    $del_id = (int)$_POST['delete_user_id'];

    $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$del_id]);
    set_flash('success', 'ছাত্রের অ্যাকাউন্ট স্থায়ীভাবে মুছে ফেলা হয়েছে।');
    redirect('/admin/students.php');
}

// সার্চ ফিল্টার
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT u.id AS user_id, u.full_name, u.email, u.status, u.is_verified, s.*
        FROM students s
        JOIN users u ON s.user_id = u.id
        WHERE u.full_name LIKE ? OR s.student_roll LIKE ? OR s.department LIKE ?
        ORDER BY s.id DESC
    ");
    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);
    $students = $stmt->fetchAll();
} else {
    $students = $pdo->query("
        SELECT u.id AS user_id, u.full_name, u.email, u.status, u.is_verified, s.*
        FROM students s
        JOIN users u ON s.user_id = u.id
        ORDER BY s.id DESC
    ")->fetchAll();
}
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:18px;">
        <h3 class="card-title" style="margin:0;">👨‍🎓 Manage All Students (<?= count($students) ?>)</h3>
        <form method="GET" action="" style="display:flex; gap:8px;">
            <input type="text" name="search" class="form-control" placeholder="নাম, রোল বা ডিপার্টমেন্ট..." value="<?= e($search) ?>" style="width:240px;">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($search !== ''): ?>
                <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-sm" style="background:#64748b; color:#fff;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Roll / ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Dept & Semester</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                    <tr><td colspan="7" style="text-align:center; color: var(--muted);">কোনো ছাত্র পাওয়া যায়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <tr>
                            <td><strong><?= e($st['student_roll']) ?></strong></td>
                            <td><?= e($st['full_name']) ?></td>
                            <td><?= e($st['email']) ?></td>
                            <td><?= e($st['department']) ?> (<?= e($st['semester']) ?>)</td>
                            <td><?= e($st['phone'] ?: 'N/A') ?></td>
                            <td>
                                <span class="badge <?= $st['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= ucfirst(e($st['status'])) ?>
                                </span>
                            </td>
                            <td style="display:flex; gap:6px;">
                                <form method="POST" action="" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="toggle_user_id" value="<?= $st['user_id'] ?>">
                                    <input type="hidden" name="current_status" value="<?= e($st['status']) ?>">
                                    <button type="submit" class="btn btn-sm <?= $st['status'] === 'active' ? 'btn-danger' : 'btn-success' ?>">
                                        <?= $st['status'] === 'active' ? 'Block' : 'Unblock' ?>
                                    </button>
                                </form>

                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('আপনি কি নিশ্চিতভাবে এই ছাত্রকে ডিলিট করতে চান?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="delete_user_id" value="<?= $st['user_id'] ?>">
                                    <button type="submit" class="btn btn-sm" style="background:#334155; color:#fff;">Delete</button>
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