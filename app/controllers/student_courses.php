<?php
// Student enrolled courses, with optional semester filter.
require_role('student');
$me = current_user();
$studentId = $me['student_id'] ?? null;
if (!$studentId) {
    $row = one("SELECT id FROM students WHERE user_id = ?", [$me['id']]);
    $studentId = $row['id'] ?? 0;
}
$semesterFilter = isset($_GET['semester']) && $_GET['semester'] !== '' ? (int) $_GET['semester'] : null;

$sql = "SELECT e.*, c.course_code, c.course_title, c.credit_hours, c.semester AS course_semester,
               c.description, tu.full_name AS teacher_name, d.name AS department_name
        FROM enrollments e
        JOIN courses c ON c.id = e.course_id
        LEFT JOIN teachers t ON t.id = c.teacher_id
        LEFT JOIN users tu ON tu.id = t.user_id
        LEFT JOIN departments d ON d.id = c.department_id
        WHERE e.student_id = ?";
$params = [$studentId];
if ($semesterFilter !== null) {
    $sql .= " AND e.semester = ?";
    $params[] = $semesterFilter;
}
$sql .= " ORDER BY e.semester, c.course_code";
$enrollments = all($sql, $params);
$semesters = all("SELECT DISTINCT semester FROM enrollments WHERE student_id = ? ORDER BY semester", [$studentId]);
render_header('Enrolled Courses');
?>
<h2 class="fw-bold mb-1">Enrolled Courses</h2>
<p class="text-muted mb-4">Browse all academic courses you are registered for.</p>

<form method="get" class="row g-2 mb-4">
    <input type="hidden" name="page" value="student_courses">
    <div class="col-auto">
        <select class="form-select" name="semester">
            <option value="">All Semesters</option>
            <?php foreach ($semesters as $s): ?>
                <option value="<?= e($s['semester']) ?>"<?= $semesterFilter === (int) $s['semester'] ? ' selected' : '' ?>>Semester <?= e($s['semester']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<?php if ($enrollments): ?>
    <div class="row g-3">
        <?php foreach ($enrollments as $enr): ?>
            <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="badge bg-primary"><?= e($enr['course_code']) ?></span>
                    <span class="badge bg-<?= $enr['status'] === 'active' ? 'success' : ($enr['status'] === 'completed' ? 'secondary' : 'danger') ?>"><?= e(ucfirst($enr['status'])) ?></span>
                </div>
                <h5 class="fw-bold mb-2"><?= e($enr['course_title']) ?></h5>
                <p class="text-muted small mb-2">
                    Instructor: <?= e($enr['teacher_name'] ?? 'To be announced') ?><br>
                    Department: <?= e($enr['department_name'] ?? '—') ?><br>
                    Semester <?= e($enr['semester']) ?> &middot; <?= e($enr['credit_hours']) ?> Credit Hours
                </p>
                <?php if (!empty($enr['description'])): ?>
                    <p class="small"><?= e(mb_strimwidth($enr['description'], 0, 140, '…')) ?></p>
                <?php endif; ?>
                <a class="btn btn-outline-primary mt-auto" href="<?= e(url('course_detail', ['id' => $enr['course_id']])) ?>">View Course</a>
            </div></div></div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-center py-5">
        <h4 class="fw-bold text-muted">No Courses Found</h4>
        <p class="text-muted">You are not enrolled in any courses for the selected filter.</p>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
