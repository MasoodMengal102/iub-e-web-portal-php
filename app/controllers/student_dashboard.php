<?php
// Student dashboard: course count, CGPA, overall attendance, recent
// announcements and recent results.
require_role('student');
$me = current_user();
$studentId = $me['student_id'] ?? null;
if (!$studentId) {
    $row = one("SELECT id FROM students WHERE user_id = ?", [$me['id']]);
    $studentId = $row['id'] ?? 0;
}
$student = one("SELECT s.*, p.name AS programme_name, d.name AS department_name
                FROM students s
                LEFT JOIN programmes p ON p.id = s.programme_id
                LEFT JOIN users u ON u.id = s.user_id
                LEFT JOIN departments d ON d.id = u.department_id
                WHERE s.id = ?", [$studentId]);

$enrollments = all("SELECT e.*, c.course_code, c.course_title, c.credit_hours, c.semester AS course_semester,
                           tu.full_name AS teacher_name, d.name AS department_name
                    FROM enrollments e
                    JOIN courses c ON c.id = e.course_id
                    LEFT JOIN teachers t ON t.id = c.teacher_id
                    LEFT JOIN users tu ON tu.id = t.user_id
                    LEFT JOIN departments d ON d.id = c.department_id
                    WHERE e.student_id = ? AND e.status = 'active'
                    ORDER BY c.course_code", [$studentId]);
$courseIds = array_map(function ($e) { return (int) $e['course_id']; }, $enrollments);

$totalClasses = 0;
$attendedClasses = 0;
$announcementCount = 0;
$recentAnnouncements = [];
if ($courseIds) {
    $in = implode(',', array_fill(0, count($courseIds), '?'));
    $row = one("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present
                FROM attendance WHERE student_id = ? AND course_id IN ($in)",
               array_merge([$studentId], $courseIds));
    $totalClasses = (int) ($row['total'] ?? 0);
    $attendedClasses = (int) ($row['present'] ?? 0);
    $announcementCount = (int) (one("SELECT COUNT(*) AS c FROM announcements WHERE course_id IN ($in)", $courseIds)['c'] ?? 0);
    $recentAnnouncements = all("SELECT a.*, c.course_code, c.course_title, tu.full_name AS teacher_name
                                FROM announcements a
                                JOIN courses c ON c.id = a.course_id
                                LEFT JOIN teachers t ON t.id = a.teacher_id
                                LEFT JOIN users tu ON tu.id = t.user_id
                                WHERE a.course_id IN ($in)
                                ORDER BY a.created_at DESC LIMIT 5", $courseIds);
}
$attendancePct = $totalClasses > 0 ? round(($attendedClasses / $totalClasses) * 100, 1) : 0.0;

$recentMarks = all("SELECT m.*, c.course_code, c.course_title
                    FROM marks m JOIN courses c ON c.id = m.course_id
                    WHERE m.student_id = ? ORDER BY m.semester DESC, c.course_code LIMIT 5", [$studentId]);
render_header('Student Dashboard');
?>
<div class="p-4 mb-4 bg-primary text-white rounded-3">
    <h2 class="fw-bold mb-1">Welcome, <?= e($me['full_name']) ?>!</h2>
    <p class="mb-0">
        <?= e($me['registration_number']) ?>
        <?php if (!empty($student['programme_name'])): ?> &middot; <?= e($student['programme_name']) ?><?php endif; ?>
        <?php if (!empty($student['department_name'])): ?> &middot; <?= e($student['department_name']) ?><?php endif; ?>
        <?php if ($student): ?> &middot; Semester <?= e($student['current_semester']) ?><?php endif; ?>
    </p>
</div>

<div class="row g-3 mb-4 text-center">
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-primary"><?= e(count($enrollments)) ?></h3>
        <p class="text-muted mb-0">Enrolled Courses</p>
        <a href="<?= e(url('student_courses')) ?>">View courses</a>
    </div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-success"><?= e(number_format((float) ($student['cgpa'] ?? 0), 2)) ?></h3>
        <p class="text-muted mb-0">CGPA (Out of 4.00)</p>
        <a href="<?= e(url('student_results')) ?>">View results</a>
    </div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 <?= $attendancePct >= 75 ? 'text-success' : 'text-danger' ?>"><?= e($attendancePct) ?>%</h3>
        <p class="text-muted mb-0">Overall Attendance (<?= e($attendedClasses) ?>/<?= e($totalClasses) ?>)</p>
        <a href="<?= e(url('student_attendance')) ?>">View attendance</a>
    </div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-warning"><?= e($announcementCount) ?></h3>
        <p class="text-muted mb-0">Course Announcements</p>
        <a href="<?= e(url('student_announcements')) ?>">View announcements</a>
    </div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <h4 class="fw-bold mb-3">My Courses</h4>
        <?php if ($enrollments): ?>
            <div class="list-group mb-4">
                <?php foreach ($enrollments as $enr): ?>
                    <a class="list-group-item list-group-item-action" href="<?= e(url('course_detail', ['id' => $enr['course_id']])) ?>">
                        <div class="d-flex justify-content-between">
                            <strong><?= e($enr['course_code']) ?> — <?= e($enr['course_title']) ?></strong>
                            <span class="badge bg-primary"><?= e($enr['credit_hours']) ?> Cr Hrs</span>
                        </div>
                        <small class="text-muted">Instructor: <?= e($enr['teacher_name'] ?? 'To be announced') ?> &middot; Semester <?= e($enr['course_semester']) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info">You are not enrolled in any active courses yet. Please contact the administrator.</div>
        <?php endif; ?>

        <h4 class="fw-bold mb-3">Recent Results</h4>
        <?php if ($recentMarks): ?>
            <div class="table-responsive"><table class="table table-striped align-middle">
                <thead><tr><th>Course</th><th>Semester</th><th>Total</th><th>Grade</th></tr></thead>
                <tbody>
                <?php foreach ($recentMarks as $m): ?>
                    <tr>
                        <td><?= e($m['course_code']) ?> — <?= e($m['course_title']) ?></td>
                        <td><?= e($m['semester']) ?></td>
                        <td><?= $m['total_marks'] !== null ? e(number_format((float) $m['total_marks'], 2)) : '—' ?></td>
                        <td><?= e($m['grade'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="text-muted">No examination records found yet.</p>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <h4 class="fw-bold mb-3">Recent Announcements</h4>
        <?php if ($recentAnnouncements): ?>
            <?php foreach ($recentAnnouncements as $ann): ?>
                <div class="card mb-3"><div class="card-body">
                    <h6 class="fw-bold mb-1"><?= e($ann['title']) ?></h6>
                    <p class="text-muted small mb-2"><?= e($ann['course_code']) ?> &middot; <?= e($ann['teacher_name'] ?? '') ?> &middot; <?= e(date('d M Y', strtotime($ann['created_at']))) ?></p>
                    <p class="mb-0"><?= e(mb_strimwidth($ann['content'], 0, 180, '…')) ?></p>
                </div></div>
            <?php endforeach; ?>
            <a class="btn btn-outline-primary" href="<?= e(url('student_announcements')) ?>">View All Announcements</a>
        <?php else: ?>
            <p class="text-muted">No announcements from your enrolled courses yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php render_footer(); ?>
