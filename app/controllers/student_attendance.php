<?php
// Student attendance: per-course percentage plus date-wise records.
require_role('student');
$me = current_user();
$studentId = $me['student_id'] ?? null;
if (!$studentId) {
    $row = one("SELECT id FROM students WHERE user_id = ?", [$me['id']]);
    $studentId = $row['id'] ?? 0;
}
$courseFilter = isset($_GET['course_id']) && $_GET['course_id'] !== '' ? (int) $_GET['course_id'] : null;

$enrollments = all("SELECT e.course_id, c.course_code, c.course_title
                    FROM enrollments e JOIN courses c ON c.id = e.course_id
                    WHERE e.student_id = ? AND e.status = 'active'
                    ORDER BY c.course_code", [$studentId]);

$stats = [];
foreach ($enrollments as $enr) {
    $row = one("SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present
                FROM attendance WHERE student_id = ? AND course_id = ?",
               [$studentId, $enr['course_id']]);
    $total = (int) ($row['total'] ?? 0);
    $present = (int) ($row['present'] ?? 0);
    $stats[] = [
        'course_id' => (int) $enr['course_id'],
        'course_code' => $enr['course_code'],
        'course_title' => $enr['course_title'],
        'total' => $total,
        'present' => $present,
        'absent' => $total - $present,
        'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0.0,
    ];
}

$recordSql = "SELECT a.attendance_date, a.status, c.course_code, c.course_title
              FROM attendance a JOIN courses c ON c.id = a.course_id
              WHERE a.student_id = ?";
$recordParams = [$studentId];
if ($courseFilter !== null) {
    $recordSql .= " AND a.course_id = ?";
    $recordParams[] = $courseFilter;
}
$recordSql .= " ORDER BY a.attendance_date DESC, c.course_code";
$records = all($recordSql, $recordParams);
render_header('Attendance Records');
?>
<h2 class="fw-bold mb-1">Attendance Records</h2>
<p class="text-muted mb-4">Course-wise attendance percentages and date-wise records. Minimum required attendance is 75%.</p>

<?php if ($stats): ?>
    <div class="table-responsive mb-4"><table class="table table-striped align-middle">
        <thead><tr><th>Course</th><th>Conducted</th><th>Present</th><th>Absent</th><th style="min-width:180px">Percentage</th><th>Standing</th></tr></thead>
        <tbody>
        <?php foreach ($stats as $st): ?>
            <tr>
                <td><strong><?= e($st['course_code']) ?></strong> — <?= e($st['course_title']) ?></td>
                <td><?= e($st['total']) ?></td>
                <td><?= e($st['present']) ?></td>
                <td><?= e($st['absent']) ?></td>
                <td>
                    <div class="progress" style="height:18px">
                        <div class="progress-bar bg-<?= $st['percentage'] >= 75 ? 'success' : 'danger' ?>" role="progressbar"
                             style="width:<?= e($st['percentage']) ?>%"><?= e($st['percentage']) ?>%</div>
                    </div>
                </td>
                <td>
                    <?php if ($st['total'] === 0): ?><span class="badge bg-secondary">No classes yet</span>
                    <?php elseif ($st['percentage'] >= 75): ?><span class="badge bg-success">Eligible</span>
                    <?php else: ?><span class="badge bg-danger">Below 75%</span><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <div class="alert alert-info">You are not enrolled in any active courses yet.</div>
<?php endif; ?>

<form method="get" class="row g-2 mb-3">
    <input type="hidden" name="page" value="student_attendance">
    <div class="col-auto"><label class="col-form-label" for="course_id">Filter by Course:</label></div>
    <div class="col-auto">
        <select class="form-select" id="course_id" name="course_id">
            <option value="">All Enrolled Courses</option>
            <?php foreach ($enrollments as $enr): ?>
                <option value="<?= e($enr['course_id']) ?>"<?= $courseFilter === (int) $enr['course_id'] ? ' selected' : '' ?>><?= e($enr['course_code']) ?> — <?= e($enr['course_title']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<h4 class="fw-bold mb-3">Date-wise Records</h4>
<?php if ($records): ?>
    <div class="table-responsive"><table class="table table-striped align-middle">
        <thead><tr><th>Date</th><th>Course</th><th>Attendance Status</th></tr></thead>
        <tbody>
        <?php foreach ($records as $rec): ?>
            <tr>
                <td><?= e(date('d M Y', strtotime($rec['attendance_date']))) ?></td>
                <td><?= e($rec['course_code']) ?> — <?= e($rec['course_title']) ?></td>
                <td><span class="badge bg-<?= $rec['status'] === 'present' ? 'success' : 'danger' ?>"><?= e(ucfirst($rec['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
<?php else: ?>
    <p class="text-muted">No attendance records found for the selected filter.</p>
<?php endif; ?>
<?php render_footer(); ?>
