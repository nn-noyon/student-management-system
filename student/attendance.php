<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_header.php';

$stmt = $pdo->prepare("
    SELECT a.*, c.course_code, c.course_name 
    FROM attendance a 
    JOIN courses c ON a.course_id = c.id 
    WHERE a.student_id = ? 
    ORDER BY a.attendance_date DESC
");
$stmt->execute([$student_id]);
$records = $stmt->fetchAll();
?>

<div class="card">
    <h3 class="card-title">📅 Class Attendance Record</h3>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($records)): ?>
                    <tr><td colspan="4" style="text-align:center; color: var(--muted);">এখনো কোনো অ্যাটেনডেন্স রেকর্ড যোগ করা হয়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($records as $rec): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($rec['attendance_date'])) ?></td>
                            <td><strong><?= e($rec['course_code']) ?></strong></td>
                            <td><?= e($rec['course_name']) ?></td>
                            <td>
                                <span class="badge <?= $rec['status'] === 'Present' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= e($rec['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_footer.php'; ?>