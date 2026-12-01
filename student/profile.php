<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $dob       = !empty($_POST['dob']) ? $_POST['dob'] : null;
    $address   = trim($_POST['address'] ?? '');

    if (empty($full_name)) {
        set_flash('danger', 'নাম খালি রাখা যাবে না!');
    } else {
        $image_name = $student['profile_image'];

        // প্রোফাইল ছবি আপলোড হ্যান্ডলিং
        if (!empty($_FILES['profile_image']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));

            if (in_array($ext, $allowed) && $_FILES['profile_image']['size'] <= 2 * 1024 * 1024) {
                $new_name = 'student_' . $student_id . '_' . time() . '.' . $ext;
                $upload_path = $_SERVER['DOCUMENT_ROOT'] . '/student_management/assets/images/' . $new_name;
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                    $image_name = $new_name;
                }
            } else {
                set_flash('danger', 'শুধুমাত্র JPG, PNG বা WEBP ছবি (সর্বোচ্চ 2MB) আপলোড করা যাবে।');
                redirect('/student/profile.php');
            }
        }

        $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?")->execute([$full_name, $user_id]);
        $pdo->prepare("UPDATE students SET phone = ?, dob = ?, address = ?, profile_image = ? WHERE id = ?")
            ->execute([$phone, $dob, $address, $image_name, $student_id]);

        $_SESSION['full_name'] = $full_name;
        set_flash('success', 'প্রোফাইল সফলভাবে আপডেট হয়েছে!');
        redirect('/student/profile.php');
    }
}

$hasPhoto = (!empty($student['profile_image']) && $student['profile_image'] !== 'default.png' && file_exists($_SERVER['DOCUMENT_ROOT'] . '/student_management/assets/images/' . $student['profile_image']));
?>

<div class="card" style="max-width: 650px;">
    <h3 class="card-title">👤 My Profile</h3>

    <div style="display:flex; align-items:center; gap:18px; margin-bottom:22px; padding-bottom:18px; border-bottom:1px solid var(--border);">
        <?php if ($hasPhoto): ?>
            <img src="<?= BASE_URL ?>/assets/images/<?= e($student['profile_image']) ?>" alt="Profile" style="width:75px; height:75px; border-radius:50%; object-fit:cover; border:2px solid var(--primary);">
        <?php else: ?>
            <div style="width:75px; height:75px; border-radius:50%; background:var(--primary); color:#fff; display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:bold;">
                <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
            </div>
        <?php endif; ?>
        <div>
            <h4><?= e($student['full_name']) ?></h4>
            <p style="font-size:14px; color:var(--muted);">Roll: <?= e($student['student_roll']) ?> | <?= e($student['department']) ?> (<?= e($student['semester']) ?>)</p>
            <p style="font-size:13px; color:var(--muted);"><?= e($student['email']) ?></p>
        </div>
    </div>

    <form method="POST" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= e($student['full_name']) ?>" required>
        </div>

        <div class="form-group">
            <label>Phone Number</label>
            <input type="text" name="phone" class="form-control" placeholder="017XXXXXXXX" value="<?= e($student['phone']) ?>">
        </div>

        <div class="form-group">
            <label>Date of Birth</label>
            <input type="date" name="dob" class="form-control" value="<?= e($student['dob']) ?>">
        </div>

        <div class="form-group">
            <label>Address</label>
            <textarea name="address" class="form-control" rows="3" placeholder="আপনার ঠিকানা লিখুন"><?= e($student['address']) ?></textarea>
        </div>

        <div class="form-group">
            <label>Profile Photo (JPG/PNG, Max 2MB)</label>
            <input type="file" name="profile_image" class="form-control" accept="image/*">
        </div>

        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_footer.php'; ?>