<?php
// Course detail: info, resources and announcements. Access for an enrolled
// student, the owning teacher, or an admin.
require_login();
$me = current_user();
$courseId = (int) ($_GET['id'] ?? 0);
$course = one("SELECT c.*, d.name AS department_name, d.code AS department_code,
                      tu.full_name AS teacher_name, tu.email AS teacher_email
               FROM courses c
               LEFT JOIN departments d ON d.id = c.department_id
               LEFT JOIN teachers t ON t.id = c.teacher_id
               LEFT JOIN users tu ON tu.id = t.user_id
               WHERE c.id = ?", [$courseId]);
if (!$course) {
    flash('Course not found.', 'danger');
    redirect('landing');
    exit;
}

$role = $me['role'] ?? '';
if ($role === 'student') {
    $studentId = $me['student_id'] ?? null;
    if (!$studentId) {
        $row = one("SELECT id FROM students WHERE user_id = ?", [$me['id']]);
        $studentId = $row['id'] ?? 0;
    }
    if (!one("SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?", [$studentId, $courseId])) {
        flash('You are not enrolled in this course.', 'danger');
        redirect('student_courses');
        exit;
    }
} elseif ($role === 'teacher') {
    $teacherId = $me['teacher_id'] ?? null;
    if (!$teacherId) {
        $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
        $teacherId = $row['id'] ?? 0;
    }
    if ((int) ($course['teacher_id'] ?? 0) !== (int) $teacherId) {
        flash('You are not the designated instructor for this course.', 'danger');
        redirect('teacher_courses');
        exit;
    }
} elseif ($role !== 'admin') {
    flash('Access denied.', 'danger');
    redirect('landing');
    exit;
}

$resources = all("SELECT * FROM course_resources WHERE course_id = ? ORDER BY uploaded_at DESC", [$courseId]);
$announcements = all("SELECT a.*, tu.full_name AS teacher_name
                      FROM announcements a
                      LEFT JOIN teachers t ON t.id = a.teacher_id
                      LEFT JOIN users tu ON tu.id = t.user_id
                      WHERE a.course_id = ? ORDER BY a.created_at DESC LIMIT 10", [$courseId]);
$roster = all("SELECT u.full_name, u.registration_number
               FROM enrollments e
               JOIN students s ON s.id = e.student_id
               JOIN users u ON u.id = s.user_id
               WHERE e.course_id = ? AND e.status = 'active'
               ORDER BY u.registration_number", [$courseId]);
render_header($course['course_code'] . ' — ' . $course['course_title']);
?>
<div class="p-4 mb-4 bg-primary text-white rounded-3">
    <span class="badge bg-light text-primary mb-2"><?= e($course['course_code']) ?></span>
    <h2 class="fw-bold mb-1"><?= e($course['course_title']) ?></h2>
    <p class="mb-0">
        <?= e($course['department_name'] ?? '') ?> &middot; Semester <?= e($course['semester']) ?>
        &middot; <?= e($course['credit_hours']) ?> Credit Hours
        &middot; <?= e(count($roster)) ?> Enrolled Students
    </p>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-4"><div class="card-body">
            <h5 class="fw-bold">Course Description / Overview</h5>
            <p class="mb-0"><?= !empty($course['description']) ? nl2br(e($course['description'])) : '<span class="text-muted">No description provided yet.</span>' ?></p>
        </div></div>

        <h4 class="fw-bold mb-3">Uploaded Resources</h4>
        <?php if ($resources): ?>
            <div class="list-group mb-4">
                <?php foreach ($resources as $res): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= e($res['title']) ?></strong>
                            <?php if (!empty($res['description'])): ?><br><small class="text-muted"><?= e($res['description']) ?></small><?php endif; ?>
                            <br><small class="text-muted">Uploaded <?= e(date('d M Y', strtotime($res['uploaded_at']))) ?></small>
                        </div>
                        <?php if (!empty($res['file'])): ?>
                            <a class="btn btn-sm btn-primary" href="<?= e($res['file']) ?>" download>Download</a>
                        <?php elseif (!empty($res['external_url'])): ?>
                            <a class="btn btn-sm btn-outline-primary" href="<?= e($res['external_url']) ?>" target="_blank" rel="noopener">Open Link</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted mb-4">No resources have been uploaded for this course yet.</p>
        <?php endif; ?>

        <h4 class="fw-bold mb-3">Course Announcements</h4>
        <?php if ($announcements): ?>
            <?php foreach ($announcements as $ann): ?>
                <div class="card mb-3"><div class="card-body">
                    <h6 class="fw-bold mb-1"><?= e($ann['title']) ?></h6>
                    <p class="text-muted small mb-2"><?= e($ann['teacher_name'] ?? '') ?> &middot; <?= e(date('d M Y, h:i A', strtotime($ann['created_at']))) ?></p>
                    <p class="mb-0"><?= nl2br(e($ann['content'])) ?></p>
                </div></div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">No announcements for this course.</p>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4"><div class="card-body">
            <h6 class="fw-bold text-muted small text-uppercase mb-3">Course Instructor</h6>
            <?php if (!empty($course['teacher_name'])): ?>
                <h5 class="fw-bold text-primary mb-1"><?= e($course['teacher_name']) ?></h5>
                <p class="text-muted mb-0"><?= e($course['teacher_email'] ?? '') ?></p>
            <?php else: ?>
                <p class="text-muted mb-0">Instructor to be announced.</p>
            <?php endif; ?>
            <?php if ($role === 'teacher'): ?>
                <hr>
                <div class="d-grid gap-2">
                    <a class="btn btn-primary" href="<?= e(url('teacher_course_manage', ['id' => $courseId])) ?>">Manage Course</a>
                    <a class="btn btn-outline-primary" href="<?= e(url('teacher_mark_attendance', ['id' => $courseId])) ?>">Mark Attendance</a>
                    <a class="btn btn-outline-primary" href="<?= e(url('teacher_enter_marks', ['id' => $courseId])) ?>">Enter Marks</a>
                </div>
            <?php endif; ?>
        </div></div>

        <?php if ($role === 'teacher' || $role === 'admin'): ?>
            <div class="card"><div class="card-body">
                <h6 class="fw-bold text-muted small text-uppercase mb-3">Enrolled Students (<?= e(count($roster)) ?>)</h6>
                <?php if ($roster): ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($roster as $st): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between">
                                <span><?= e($st['full_name']) ?></span>
                                <small class="text-muted"><?= e($st['registration_number']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="text-muted mb-0">No students enrolled yet.</p>
                <?php endif; ?>
            </div></div>
        <?php endif; ?>
    </div>
</div>
<?php render_footer(); ?>
