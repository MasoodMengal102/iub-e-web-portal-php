<?php
// Mark attendance for one class session date. Existing records for the same
// student/course/date are updated (upsert), never duplicated.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courseId = (int) ($_GET['id'] ?? $_POST['course_id'] ?? 0);
$course = one("SELECT * FROM courses WHERE id = ? AND teacher_id = ?", [$courseId, $teacherId]);
if (!$course) {
    flash('Course not found or you are not the designated instructor for this course.', 'danger');
    redirect('teacher_attendance');
    exit;
}
$roster = all("SELECT s.id AS student_id, u.full_name, u.registration_number
               FROM enrollments e
               JOIN students s ON s.id = e.student_id
               JOIN users u ON u.id = s.user_id
               WHERE e.course_id = ? AND e.status = 'active'
               ORDER BY u.registration_number", [$courseId]);

$validDate = function ($value) {
    $dt = DateTime::createFromFormat('Y-m-d', (string) $value);
    return $dt && $dt->format('Y-m-d') === $value;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $targetDate = $_POST['attendance_date'] ?? date('Y-m-d');
    if (!$validDate($targetDate)) {
        flash('Please select a valid class session date.', 'danger');
        redirect('teacher_mark_attendance', ['id' => $courseId]);
        exit;
    }
    $saved = 0;
    try {
        db()->beginTransaction();
        foreach ($roster as $st) {
            $status = $_POST['status_' . $st['student_id']] ?? 'absent';
            if (!in_array($status, ['present', 'absent'], true)) $status = 'absent';
            $existing = one("SELECT id FROM attendance WHERE student_id = ? AND course_id = ? AND attendance_date = ?",
                            [$st['student_id'], $courseId, $targetDate]);
            if ($existing) {
                q("UPDATE attendance SET status = ?, created_by = ? WHERE id = ?",
                  [$status, $teacherId, $existing['id']]);
            } else {
                q("INSERT INTO attendance (student_id, course_id, attendance_date, status, created_by)
                   VALUES (?, ?, ?, ?, ?)",
                  [$st['student_id'], $courseId, $targetDate, $status, $teacherId]);
            }
            $saved++;
        }
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) db()->rollBack();
        flash('Could not save attendance. Please try again.', 'danger');
        redirect('teacher_mark_attendance', ['id' => $courseId, 'date' => $targetDate]);
        exit;
    }
    log_activity('ATTENDANCE_UPLOADED', 'Uploaded attendance for ' . $course['course_code'] . ' on ' . $targetDate . ' (' . $saved . ' students)');
    flash('Attendance for ' . $course['course_code'] . ' on ' . $targetDate . ' saved successfully!', 'success');
    redirect('teacher_view_attendance', ['id' => $courseId]);
    exit;
}

$sessionDate = $_GET['date'] ?? date('Y-m-d');
if (!$validDate($sessionDate)) $sessionDate = date('Y-m-d');
$existing = [];
foreach (all("SELECT student_id, status FROM attendance WHERE course_id = ? AND attendance_date = ?",
             [$courseId, $sessionDate]) as $rec) {
    $existing[(int) $rec['student_id']] = $rec['status'];
}
render_header('Mark Attendance — ' . $course['course_code']);
?>
<h2 class="fw-bold mb-1">Mark Attendance</h2>
<p class="text-muted mb-4"><?= e($course['course_code']) ?> — <?= e($course['course_title']) ?> &middot; Record student attendance session.</p>

<form method="get" class="row g-2 mb-4">
    <input type="hidden" name="page" value="teacher_mark_attendance">
    <input type="hidden" name="id" value="<?= e($courseId) ?>">
    <div class="col-auto"><label class="col-form-label" for="date">Class Session Date</label></div>
    <div class="col-auto"><input class="form-control" type="date" id="date" name="date" value="<?= e($sessionDate) ?>"></div>
    <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Load Date</button></div>
    <?php if ($existing): ?>
        <div class="col-auto"><span class="badge bg-warning text-dark align-middle">Attendance already marked for this date — saving will update it.</span></div>
    <?php endif; ?>
</form>

<?php if ($roster): ?>
    <form method="post" action="<?= e(url('teacher_mark_attendance', ['id' => $courseId])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="attendance_date" value="<?= e($sessionDate) ?>">
        <div class="mb-3">
            <button class="btn btn-sm btn-outline-success" type="button" onclick="setAll('present')">Mark All Present</button>
            <button class="btn btn-sm btn-outline-danger" type="button" onclick="setAll('absent')">Mark All Absent</button>
        </div>
        <div class="table-responsive"><table class="table table-striped align-middle">
            <thead><tr><th>#</th><th>Roll Number</th><th>Student Name</th><th>Attendance Status</th></tr></thead>
            <tbody>
            <?php foreach ($roster as $i => $st): ?>
                <?php $current = $existing[(int) $st['student_id']] ?? 'present'; ?>
                <tr>
                    <td><?= e($i + 1) ?></td>
                    <td><?= e($st['registration_number']) ?></td>
                    <td><?= e($st['full_name']) ?></td>
                    <td>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input att-present" type="radio"
                                   name="status_<?= e($st['student_id']) ?>" value="present"
                                   id="p_<?= e($st['student_id']) ?>"<?= $current === 'present' ? ' checked' : '' ?>>
                            <label class="form-check-label text-success fw-bold" for="p_<?= e($st['student_id']) ?>">Present</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input att-absent" type="radio"
                                   name="status_<?= e($st['student_id']) ?>" value="absent"
                                   id="a_<?= e($st['student_id']) ?>"<?= $current === 'absent' ? ' checked' : '' ?>>
                            <label class="form-check-label text-danger fw-bold" for="a_<?= e($st['student_id']) ?>">Absent</label>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <button class="btn btn-primary" type="submit">Save Attendance</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('teacher_view_attendance', ['id' => $courseId])) ?>">View Records</a>
    </form>
    <script>
    function setAll(status) {
        document.querySelectorAll(status === 'present' ? '.att-present' : '.att-absent')
            .forEach(function (el) { el.checked = true; });
    }
    </script>
<?php else: ?>
    <div class="alert alert-info">No students are enrolled in this course yet, so there is no attendance to mark.</div>
<?php endif; ?>
<?php render_footer(); ?>
