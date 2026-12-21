<?php
// Teacher assigned courses list with quick actions.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courses = all("SELECT c.*, d.name AS department_name,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'active') AS student_count,
                       (SELECT COUNT(*) FROM course_resources r WHERE r.course_id = c.id) AS resources_count
                FROM courses c
                LEFT JOIN departments d ON d.id = c.department_id
                WHERE c.teacher_id = ?
                ORDER BY c.course_code", [$teacherId]);
render_header('My Assigned Courses');
?>
<h2 class="fw-bold mb-1">My Assigned Courses</h2>
<p class="text-muted mb-4">Courses assigned to you for teaching.</p>

<?php if ($courses): ?>
    <div class="row g-3">
        <?php foreach ($courses as $c): ?>
            <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body d-flex flex-column">
                <span class="badge bg-primary align-self-start mb-2"><?= e($c['course_code']) ?></span>
                <h5 class="fw-bold mb-2"><?= e($c['course_title']) ?></h5>
                <p class="text-muted small mb-2">
                    <?= e($c['department_name'] ?? '') ?> &middot; Semester <?= e($c['semester']) ?> &middot; <?= e($c['credit_hours']) ?> Credit Hours<br>
                    <?= e($c['student_count']) ?> Enrolled Students &middot; <?= e($c['resources_count']) ?> Resources
                </p>
                <?php if (!empty($c['description'])): ?>
                    <p class="small"><?= e(mb_strimwidth($c['description'], 0, 140, '…')) ?></p>
                <?php endif; ?>
                <div class="mt-auto d-grid gap-2">
                    <a class="btn btn-primary" href="<?= e(url('teacher_course_manage', ['id' => $c['id']])) ?>">Manage Course</a>
                    <div class="btn-group">
                        <a class="btn btn-outline-primary" href="<?= e(url('teacher_mark_attendance', ['id' => $c['id']])) ?>">Attendance</a>
                        <a class="btn btn-outline-primary" href="<?= e(url('teacher_enter_marks', ['id' => $c['id']])) ?>">Marks</a>
                        <a class="btn btn-outline-secondary" href="<?= e(url('course_detail', ['id' => $c['id']])) ?>">View</a>
                    </div>
                </div>
            </div></div></div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-center py-5">
        <h4 class="fw-bold text-muted">No Courses Assigned</h4>
        <p class="text-muted">Contact the administrator to assign courses.</p>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
