<?php
// Teacher attendance: assigned courses with session counts, mark/view links.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courses = all("SELECT c.*, d.name AS department_name,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'active') AS student_count,
                       (SELECT COUNT(DISTINCT a.attendance_date) FROM attendance a WHERE a.course_id = c.id) AS total_sessions
                FROM courses c
                LEFT JOIN departments d ON d.id = c.department_id
                WHERE c.teacher_id = ?
                ORDER BY c.course_code", [$teacherId]);
render_header('Class Attendance Management');
?>
<h2 class="fw-bold mb-1">Class Attendance Management</h2>
<p class="text-muted mb-4">Select a course to record or review classroom attendance.</p>

<?php if ($courses): ?>
    <div class="table-responsive"><table class="table table-striped align-middle">
        <thead><tr><th>Course</th><th>Semester</th><th>Enrolled Students</th><th>Sessions Recorded</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($courses as $c): ?>
            <tr>
                <td><strong><?= e($c['course_code']) ?></strong> — <?= e($c['course_title']) ?><br>
                    <small class="text-muted"><?= e($c['department_name'] ?? '') ?></small></td>
                <td><?= e($c['semester']) ?></td>
                <td><?= e($c['student_count']) ?></td>
                <td><?= e($c['total_sessions']) ?></td>
                <td class="text-nowrap">
                    <a class="btn btn-sm btn-primary" href="<?= e(url('teacher_mark_attendance', ['id' => $c['id']])) ?>">Mark Attendance</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('teacher_view_attendance', ['id' => $c['id']])) ?>">View Records</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <div class="alert alert-info">You have no active courses assigned for attendance tracking.</div>
<?php endif; ?>
<?php render_footer(); ?>
