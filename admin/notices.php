<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_header.php';

// নতুন নোটিশ প্রকাশ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['publish_notice'])) {
    verify_csrf();
    $title   = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (empty($title) || empty($message)) {
        set_flash('danger', 'নোটিশের শিরোনাম এবং বিস্তারিত লিখুন!');
    } else {
        $stmt = $pdo->prepare("INSERT INTO notices (title, message, created_by) VALUES (?, ?, ?)");
        $stmt->execute([$title, $message, $admin_id]);
        set_flash('success', 'নতুন নোটিশ সফলভাবে প্রকাশ করা হয়েছে!');
        redirect('/admin/notices.php');
    }
}

// নোটিশ ডিলিট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notice_id'])) {
    verify_csrf();
    $del_id = (int)$_POST['delete_notice_id'];
    $pdo->prepare("DELETE FROM notices WHERE id = ?")->execute([$del_id]);
    set_flash('success', 'নোটিশটি মুছে ফেলা হয়েছে।');
    redirect('/admin/notices.php');
}

$notices = $pdo->query("SELECT * FROM notices ORDER BY id DESC")->fetchAll();
?>

<div class="card" style="max-width: 700px;">
    <h3 class="card-title">📢 Publish New Notice</h3>
    <form method="POST" action="">
        <?= csrf_field() ?>
        <div class="form-group">
            <label>Notice Title (শিরোনাম)</label>
            <input type="text" name="title" class="form-control" placeholder="যেমন: Mid-Term Exam Routine Published" required>
        </div>

        <div class="form-group">
            <label>Notice Details (বিস্তারিত বার্তা)</label>
            <textarea name="message" class="form-control" rows="4" placeholder="নোটিশের বিস্তারিত বিবরণ লিখুন..." required></textarea>
        </div>

        <button type="submit" name="publish_notice" class="btn btn-primary">Publish Notice</button>
    </form>
</div>

<div class="card">
    <h3 class="card-title">📋 All Published Notices</h3>
    <?php if (empty($notices)): ?>
        <p style="color: var(--muted);">এখনো কোনো নোটিশ প্রকাশ করা হয়নি।</p>
    <?php else: ?>
        <?php foreach ($notices as $n): ?>
            <div style="padding: 15px 0; border-bottom: 1px solid var(--border); display:flex; justify-content:space-between; align-items:start; gap:15px;">
                <div>
                    <strong style="color: var(--primary); font-size:16px;"><?= e($n['title']) ?></strong>
                    <div style="font-size:12px; color:var(--muted); margin:4px 0 8px;">Published on: <?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
                    <p style="font-size:14px;"><?= nl2br(e($n['message'])) ?></p>
                </div>
                <form method="POST" action="" onsubmit="return confirm('এই নোটিশটি ডিলিট করতে চান?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete_notice_id" value="<?= $n['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_footer.php'; ?>