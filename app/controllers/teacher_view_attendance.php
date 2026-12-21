<?php
// View course attendance: per-student summary, session dates and records.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courseId = (int) ($_GET['id'] ?? 0);
$course = one("SELECT * FROM courses WHERE id = ? AND teacher_id = ?", [$courseId, $teacherId]);
if (!$course) {
    flash('Course not found or you are not the designated instructor for this course.', 'danger');
    redirect('teacher_attendance');
    exit;
}
$summary = all("SELECT s.id AS student_id, u.full_name, u.registration_number,
                       (SELECT COUNT(*) FROM attendance a WHERE a.course_id = ? AND a.student_id = s.id AND a.status = 'present') AS present_count,
                       (SELECT COUNT(*) FROM attendance a WHERE a.course_id = ? AND a.student_id = s.id AND a.status = 'absent') AS absent_count
                FROM enrollments e
                JOIN students s ON s.id = e.student_id
                JOIN users u ON u.id = s.user_id
                WHERE e.course_id = ? AND e.status = 'active'
                ORDER BY u.registration_number", [$courseId, $courseId, $courseId]);
$dates = all("SELECT DISTINCT attendance_date FROM attendance WHERE course_id = ? ORDER BY attendance_date DESC", [$courseId]);
$records = all("SELECT a.attendance_date, a.status, u.full_name, u.registration_number
                FROM attendance a
                JOIN students s ON s.id = a.student_id
                JOIN users u ON u.id = s.user_id
                WHERE a.course_id = ?
                ORDER BY a.attendance_date DESC, u.registration_number
                LIMIT 300", [$courseId]);
render_header('Attendance Records — ' . $course['course_code']);
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h2 class="fw-bold mb-1">Attendance Records</h2>
        <p class="text-muted mb-0"><?= e($course['course_code']) ?> — <?= e($course['course_title']) ?> &middot; Complete course attendance history and student percentages.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('teacher_mark_attendance', ['id' => $courseId])) ?>">Mark Attendance</a>
</div>

<div class="row g-3 mb-4 text-center">
    <div class="col-md-4"><div class="card"><div class="card-body">
        <h3 class="fw-bold mb-0 text-primary"><?= e(count($dates)) ?></h3>
        <p class="text-muted mb-0">Sessions Recorded</p>
    </div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body">
        <h3 class="fw-bold mb-0 text-secondary"><?= e(count($summary)) ?></h3>
        <p class="text-muted mb-0">Enrolled Students</p>
    </div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body">
        <h3 class="fw-bold mb-0 text-success"><?= $dates ? e(date('d M Y', strtotime($dates[0]['attendance_date']))) : '—' ?></h3>
        <p class="text-muted mb-0">Last Session Date</p>
    </div></div></div>
</div>

<?php if ($dates): ?>
    <p class="mb-4"><strong>Session Dates:</strong>
        <?php foreach ($dates as $d): ?>
            <a class="badge bg-light text-dark text-decoration-none border me-1"
               href="<?= e(url('teacher_mark_attendance', ['id' => $courseId, 'date' => $d['attendance_date']])) ?>"><?= e(date('d M Y', strtotime($d['attendance_date']))) ?></a>
        <?php endforeach; ?>
    </p>
<?php else: ?>
    <div class="alert alert-info">No class sessions marked yet for this course.</div>
<?php endif; ?>

<h4 class="fw-bold mb-3">Student Summary</h4>
<?php if ($summary): ?>
    <div class="table-responsive mb-4"><table class="table table-striped align-middle">
        <thead><tr><th>Roll Number</th><th>Student Name</th><th>Present</th><th>Absent</th><th>Total</th><th style="min-width:160px">Percentage</th></tr></thead>
        <tbody>
        <?php foreach ($summary as $st): ?>
            <?php
                $present = (int) $st['present_count'];
                $absent = (int) $st['absent_count'];
                $total = $present + $absent;
                $pct = $total > 0 ? round(($present / $total) * 100, 1) : 0.0;
            ?>
            <tr>
                <td><?= e($st['registration_number']) ?></td>
                <td><?= e($st['full_name']) ?></td>
                <td><?= e($present) ?></td>
                <td><?= e($absent) ?></td>
                <td><?= e($total) ?></td>
                <td>
                    <div class="progress" style="height:18px">
                        <div class="progress-bar bg-<?= $pct >= 75 ? 'success' : 'danger' ?>" role="progressbar" style="width:<?= e($pct) ?>%"><?= e($pct) ?>%</div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <p class="text-muted">No students enrolled in this course yet.</p>
<?php endif; ?>

<?php if ($records): ?>
    <h4 class="fw-bold mb-3">Session Records</h4>
    <div class="table-responsive"><table class="table table-striped align-middle">
        <thead><tr><th>Date</th><th>Roll Number</th><th>Student Name</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($records as $rec): ?>
            <tr>
                <td><?= e(date('d M Y', strtotime($rec['attendance_date']))) ?></td>
                <td><?= e($rec['registration_number']) ?></td>
                <td><?= e($rec['full_name']) ?></td>
                <td><span class="badge bg-<?= $rec['status'] === 'present' ? 'success' : 'danger' ?>"><?= e(ucfirst($rec['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php endif; ?>
<?php render_footer(); ?>
