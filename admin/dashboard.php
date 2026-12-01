<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_header.php';

$total_students    = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_courses     = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$total_enrollments = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
$total_notices     = $pdo->query("SELECT COUNT(*) FROM notices")->fetchColumn();

// সর্বশেষ ৫ জন নিবন্ধিত ছাত্র
$recentStudents = $pdo->query("
    SELECT u.full_name, u.email, u.status, u.is_verified, s.student_roll, s.department, s.semester
    FROM students s
    JOIN users u ON s.user_id = u.id
    ORDER BY s.id DESC LIMIT 5
")->fetchAll();
?>

<div class="stats-grid">
    <div class="stat-card">
        <h4>Total Students</h4>
        <div class="number"><?= $total_students ?></div>
    </div>
    <div class="stat-card">
        <h4>Total Courses</h4>
        <div class="number"><?= $total_courses ?></div>
    </div>
    <div class="stat-card">
        <h4>Total Enrollments</h4>
        <div class="number"><?= $total_enrollments ?></div>
    </div>
    <div class="stat-card">
        <h4>Active Notices</h4>
        <div class="number"><?= $total_notices ?></div>
    </div>
</div>

<div class="card">
    <h3 class="card-title">🆕 Recently Registered Students</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Roll / ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Verification</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentStudents)): ?>
                    <tr><td colspan="7" style="text-align:center; color: var(--muted);">এখনো কোনো ছাত্র নিবন্ধন করেনি।</td></tr>
                <?php else: ?>
                    <?php foreach ($recentStudents as $st): ?>
                        <tr>
                            <td><strong><?= e($st['student_roll']) ?></strong></td>
                            <td><?= e($st['full_name']) ?></td>
                            <td><?= e($st['email']) ?></td>
                            <td><?= e($st['department']) ?></td>
                            <td><?= e($st['semester']) ?></td>
                            <td>
                                <span class="badge <?= $st['is_verified'] ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $st['is_verified'] ? 'Verified' : 'Pending' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $st['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= ucfirst(e($st['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/admin_footer.php'; ?>