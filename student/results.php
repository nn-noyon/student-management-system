<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_header.php';

$stmt = $pdo->prepare("
    SELECT r.*, c.course_code, c.course_name, c.credit 
    FROM results r 
    JOIN courses c ON r.course_id = c.id 
    WHERE r.student_id = ? 
    ORDER BY c.course_code ASC
");
$stmt->execute([$student_id]);
$results = $stmt->fetchAll();

$total_credits = 0;
$weighted_points = 0;
foreach ($results as $r) {
    $total_credits += $r['credit'];
    $weighted_points += ($r['gpa'] * $r['credit']);
}
$cgpa = ($total_credits > 0) ? number_format($weighted_points / $total_credits, 2) : '0.00';
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h3 class="card-title" style="margin:0;">📝 Academic Result Sheet</h3>
        <span class="badge badge-success" style="font-size:15px; padding:8px 14px;">CGPA: <?= $cgpa ?></span>
    </div>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Course Code</th>
                    <th>Course Name</th>
                    <th>Credit</th>
                    <th>Marks</th>
                    <th>Grade</th>
                    <th>GPA</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($results)): ?>
                    <tr><td colspan="6" style="text-align:center; color: var(--muted);">এখনো কোনো পরীক্ষার রেজাল্ট প্রকাশিত হয়নি।</td></tr>
                <?php else: ?>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td><strong><?= e($row['course_code']) ?></strong></td>
                            <td><?= e($row['course_name']) ?></td>
                            <td><?= e($row['credit']) ?></td>
                            <td><?= e($row['marks']) ?></td>
                            <td>
                                <span class="badge <?= $row['grade'] === 'F' ? 'badge-danger' : 'badge-success' ?>">
                                    <?= e($row['grade']) ?>
                                </span>
                            </td>
                            <td><strong><?= number_format($row['gpa'], 2) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/student_management/includes/student_footer.php'; ?>