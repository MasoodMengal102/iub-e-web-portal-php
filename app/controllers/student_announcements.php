<?php
// Student announcements from enrolled (active) courses, optional course filter.
require_role('student');
$me = current_user();
$studentId = $me['student_id'] ?? null;
if (!$studentId) {
    $row = one("SELECT id FROM students WHERE user_id = ?", [$me['id']]);
    $studentId = $row['id'] ?? 0;
}
$courseFilter = isset($_GET['course_id']) && $_GET['course_id'] !== '' ? (int) $_GET['course_id'] : null;

$courses = all("SELECT c.id, c.course_code, c.course_title
                FROM enrollments e JOIN courses c ON c.id = e.course_id
                WHERE e.student_id = ? AND e.status = 'active'
                ORDER BY c.course_code", [$studentId]);

$sql = "SELECT a.*, c.course_code, c.course_title, tu.full_name AS teacher_name
        FROM announcements a
        JOIN courses c ON c.id = a.course_id
        JOIN enrollments e ON e.course_id = a.course_id AND e.student_id = ? AND e.status = 'active'
        LEFT JOIN teachers t ON t.id = a.teacher_id
        LEFT JOIN users tu ON tu.id = t.user_id
        WHERE 1 = 1";
$params = [$studentId];
if ($courseFilter !== null) {
    $sql .= " AND a.course_id = ?";
    $params[] = $courseFilter;
}
$sql .= " ORDER BY a.created_at DESC";
$announcements = all($sql, $params);
render_header('Course Announcements');
?>
<h2 class="fw-bold mb-1">Course Announcements</h2>
<p class="text-muted mb-4">Notices posted by teachers for your enrolled courses.</p>

<form method="get" class="row g-2 mb-4">
    <input type="hidden" name="page" value="student_announcements">
    <div class="col-auto"><label class="col-form-label" for="course_id">Filter by Course:</label></div>
    <div class="col-auto">
        <select class="form-select" id="course_id" name="course_id">
            <option value="">All My Courses</option>
            <?php foreach ($courses as $c): ?>
                <option value="<?= e($c['id']) ?>"<?= $courseFilter === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['course_code']) ?> — <?= e($c['course_title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<?php if ($announcements): ?>
    <?php foreach ($announcements as $ann): ?>
        <div class="card mb-3"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <h5 class="fw-bold text-primary mb-1"><?= e($ann['title']) ?></h5>
                <span class="badge bg-primary"><?= e($ann['course_code']) ?></span>
            </div>
            <p class="text-muted small mb-2">
                <?= e($ann['course_title']) ?> &middot; <?= e($ann['teacher_name'] ?? '') ?>
                &middot; <?= e(date('d M Y, h:i A', strtotime($ann['created_at']))) ?>
            </p>
            <p class="mb-0"><?= nl2br(e($ann['content'])) ?></p>
        </div></div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="text-center py-5">
        <h4 class="fw-bold text-muted">No Announcements Found</h4>
        <p class="text-muted">There are no announcements for the selected filter.</p>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
