<?php
// Teacher marks: assigned courses with grading progress and lock status.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courses = all("SELECT c.*, d.name AS department_name,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'active') AS enrolled_count,
                       (SELECT COUNT(*) FROM marks m WHERE m.course_id = c.id AND m.total_marks IS NOT NULL) AS graded_count,
                       (SELECT COUNT(*) FROM marks m WHERE m.course_id = c.id AND m.is_locked = 1) AS locked_count
                FROM courses c
                LEFT JOIN departments d ON d.id = c.department_id
                WHERE c.teacher_id = ?
                ORDER BY c.course_code", [$teacherId]);
render_header('Examination Marks & Grading');
?>
<h2 class="fw-bold mb-1">Examination Marks &amp; Grading</h2>
<p class="text-muted mb-4">Select a course to enter midterm (30), final (50) and assignment (20) marks.</p>

<?php if ($courses): ?>
    <div class="table-responsive"><table class="table table-striped align-middle">
        <thead><tr><th>Course</th><th>Semester</th><th>Enrolled</th><th style="min-width:200px">Grading Progress</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($courses as $c): ?>
            <?php
                $enrolled = (int) $c['enrolled_count'];
                $graded = (int) $c['graded_count'];
                $pct = $enrolled > 0 ? round(($graded / $enrolled) * 100) : 0;
            ?>
            <tr>
                <td><strong><?= e($c['course_code']) ?></strong> — <?= e($c['course_title']) ?><br>
                    <small class="text-muted"><?= e($c['department_name'] ?? '') ?></small></td>
                <td><?= e($c['semester']) ?></td>
                <td><?= e($enrolled) ?></td>
                <td>
                    <div class="progress" style="height:18px">
                        <div class="progress-bar" role="progressbar" style="width:<?= e($pct) ?>%"><?= e($graded) ?>/<?= e($enrolled) ?></div>
                    </div>
                </td>
                <td>
                    <?php if ((int) $c['locked_count'] > 0): ?>
                        <span class="badge bg-dark">Marks Finalized / Locked (<?= e($c['locked_count']) ?>)</span>
                    <?php else: ?>
                        <span class="badge bg-success">Editable</span>
                    <?php endif; ?>
                </td>
                <td><a class="btn btn-sm btn-primary" href="<?= e(url('teacher_enter_marks', ['id' => $c['id']])) ?>">Enter Marks</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <div class="alert alert-info">You have no active courses assigned for examination grading.</div>
<?php endif; ?>
<?php render_footer(); ?>
