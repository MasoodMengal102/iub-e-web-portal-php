<?php
// Teacher dashboard: assigned courses with student/resource/announcement
// counts and recent announcements.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$teacher = one("SELECT * FROM teachers WHERE id = ?", [$teacherId]);
$courses = all("SELECT c.*, d.name AS department_name,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'active') AS student_count,
                       (SELECT COUNT(*) FROM course_resources r WHERE r.course_id = c.id) AS resources_count,
                       (SELECT COUNT(*) FROM announcements a WHERE a.course_id = c.id) AS announcements_count
                FROM courses c
                LEFT JOIN departments d ON d.id = c.department_id
                WHERE c.teacher_id = ?
                ORDER BY c.course_code", [$teacherId]);
$totalStudents = 0;
foreach ($courses as $c) {
    $totalStudents += (int) $c['student_count'];
}
$recentAnnouncements = all("SELECT a.*, c.course_code
                            FROM announcements a JOIN courses c ON c.id = a.course_id
                            WHERE a.teacher_id = ?
                            ORDER BY a.created_at DESC LIMIT 5", [$teacherId]);
render_header('Faculty Dashboard');
?>
<div class="p-4 mb-4 bg-primary text-white rounded-3">
    <h2 class="fw-bold mb-1">Faculty Dashboard</h2>
    <p class="mb-0">Welcome, <?= e($me['full_name']) ?> (<?= e($me['registration_number']) ?>)
        <?php if (!empty($teacher['qualification'])): ?> &middot; <?= e($teacher['qualification']) ?><?php endif; ?>
        <?php if (!empty($teacher['office_location'])): ?> &middot; <?= e($teacher['office_location']) ?><?php endif; ?>
    </p>
</div>

<div class="row g-3 mb-4 text-center">
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-secondary"><?= e(count($courses)) ?></h3>
        <p class="text-muted mb-0">Assigned Courses<br><small>Active courses assigned for teaching</small></p>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-primary"><?= e($totalStudents) ?></h3>
        <p class="text-muted mb-0">Total Students Enrolled<br><small>Across all your assigned courses</small></p>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h5 class="fw-bold mb-2">Quick Actions</h5>
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('teacher_attendance')) ?>">Attendance</a>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('teacher_marks')) ?>">Marks</a>
            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('teacher_announcements')) ?>">Announcements</a>
        </div>
    </div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <h4 class="fw-bold mb-3">My Assigned Courses</h4>
        <?php if ($courses): ?>
            <div class="table-responsive"><table class="table table-striped align-middle">
                <thead><tr><th>Course</th><th>Semester</th><th>Students</th><th>Resources</th><th>Announcements</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><strong><?= e($c['course_code']) ?></strong> — <?= e($c['course_title']) ?><br>
                            <small class="text-muted"><?= e($c['department_name'] ?? '') ?> &middot; <?= e($c['credit_hours']) ?> Cr Hrs</small></td>
                        <td><?= e($c['semester']) ?></td>
                        <td><?= e($c['student_count']) ?></td>
                        <td><?= e($c['resources_count']) ?></td>
                        <td><?= e($c['announcements_count']) ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-primary" href="<?= e(url('teacher_course_manage', ['id' => $c['id']])) ?>">Manage</a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('course_detail', ['id' => $c['id']])) ?>">View</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <div class="text-center py-4">
                <h4 class="fw-bold text-muted">No Courses Assigned</h4>
                <p class="text-muted">Contact the administrator to assign courses.</p>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <h4 class="fw-bold mb-3">Recent Announcements</h4>
        <?php if ($recentAnnouncements): ?>
            <?php foreach ($recentAnnouncements as $ann): ?>
                <div class="card mb-3"><div class="card-body">
                    <h6 class="fw-bold mb-1"><?= e($ann['title']) ?></h6>
                    <p class="text-muted small mb-1"><?= e($ann['course_code']) ?> &middot; <?= e(date('d M Y', strtotime($ann['created_at']))) ?></p>
                    <p class="mb-0 small"><?= e(mb_strimwidth($ann['content'], 0, 140, '…')) ?></p>
                </div></div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">You have not posted any announcements yet.</p>
        <?php endif; ?>
        <a class="btn btn-outline-primary" href="<?= e(url('teacher_announcements')) ?>">Post Announcement</a>
    </div>
</div>
<?php render_footer(); ?>
