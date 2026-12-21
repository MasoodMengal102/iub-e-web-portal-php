<?php
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'remove') {
        $id = (int)($_POST['enrollment_id'] ?? 0);
        $enr = $id ? one(
            'SELECT e.id, u.full_name, c.course_code
               FROM enrollments e
               JOIN students s ON s.id = e.student_id
               JOIN users u    ON u.id = s.user_id
               JOIN courses c  ON c.id = e.course_id
              WHERE e.id = ?',
            [$id]
        ) : null;
        if (!$enr) {
            flash('Enrollment not found.', 'danger');
        } else {
            q('DELETE FROM enrollments WHERE id = ?', [$id]);
            log_activity('ENROLLMENT_REMOVED', "Removed {$enr['full_name']} from {$enr['course_code']}");
            flash("Enrollment for {$enr['full_name']} in {$enr['course_code']} has been removed.", 'success');
        }
        $keep = (int)($_POST['course_id'] ?? 0);
        redirect('admin_enrollments', $keep ? ['course_id' => $keep] : []);
        exit;
    }

    // create
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId  = (int)($_POST['course_id'] ?? 0);
    $semester  = (int)($_POST['semester'] ?? 1);

    if (!$studentId || !$courseId) {
        flash('Both student and course must be selected.', 'danger');
    } elseif ($semester < 1 || $semester > 8) {
        flash('Semester must be between 1 and 8.', 'danger');
    } else {
        $student = one(
            'SELECT s.id, u.full_name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ?',
            [$studentId]
        );
        $course = one('SELECT id, course_code FROM courses WHERE id = ?', [$courseId]);
        if (!$student || !$course) {
            flash('Selected student or course does not exist.', 'danger');
        } elseif (one('SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?', [$studentId, $courseId])) {
            flash('This student is already enrolled in this course.', 'warning');
        } else {
            q("INSERT INTO enrollments (student_id, course_id, semester, status) VALUES (?, ?, ?, 'active')",
              [$studentId, $courseId, $semester]);
            log_activity('STUDENT_ENROLLED', "Enrolled {$student['full_name']} into {$course['course_code']}");
            flash("Successfully enrolled {$student['full_name']} in {$course['course_code']}!", 'success');
        }
    }
    redirect('admin_enrollments', $courseId ? ['course_id' => $courseId] : []);
    exit;
}

$courses = all('SELECT id, course_code, course_title, semester FROM courses ORDER BY semester, course_code');
$students = all(
    "SELECT s.id, s.current_semester, u.full_name, u.registration_number
       FROM students s JOIN users u ON u.id = s.user_id
      WHERE u.status = 'active' ORDER BY u.full_name"
);

$selectedCourseId = (int)($_GET['course_id'] ?? 0);
$where = $selectedCourseId ? 'WHERE e.course_id = ?' : '';
$params = $selectedCourseId ? [$selectedCourseId] : [];
$enrollments = all(
    "SELECT e.id, e.semester, e.status, u.full_name, u.registration_number, c.course_code, c.course_title
       FROM enrollments e
       JOIN students s ON s.id = e.student_id
       JOIN users u    ON u.id = s.user_id
       JOIN courses c  ON c.id = e.course_id
       $where ORDER BY e.id DESC LIMIT 100",
    $params
);

render_header('Manage Enrollments');
?>
<div class="container py-4">
  <h2 class="fw-bold mb-3">Manage Enrollments</h2>
  <div class="row g-3">
    <div class="col-lg-4">
      <form method="post" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <h5 class="fw-bold">Enroll Student</h5>
        <div class="mb-3">
          <label class="form-label">Student *</label>
          <select name="student_id" class="form-select" required>
            <option value="">Select student</option>
            <?php foreach ($students as $s): ?>
              <option value="<?= (int)$s['id'] ?>"><?= e($s['full_name']) ?> (<?= e($s['registration_number']) ?>) - Sem <?= (int)$s['current_semester'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Course *</label>
          <select name="course_id" class="form-select" required>
            <option value="">Select course</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $selectedCourseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code']) ?> - <?= e($c['course_title']) ?> (Sem <?= (int)$c['semester'] ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Semester *</label>
          <input type="number" name="semester" min="1" max="8" value="1" class="form-control" required>
        </div>
        <button class="btn btn-primary" type="submit">Enroll Student</button>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
          <span>Enrollments <small class="text-muted fw-normal">(latest 100)</small></span>
          <form method="get" class="d-flex gap-2">
            <input type="hidden" name="page" value="admin_enrollments">
            <select name="course_id" class="form-select form-select-sm" onchange="this.form.submit()">
              <option value="">All Courses</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $selectedCourseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code']) ?> - <?= e($c['course_title']) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>#</th><th>Student</th><th>Reg No</th><th>Course</th><th>Sem</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php if (!$enrollments): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">No enrollments found.</td></tr>
            <?php else: foreach ($enrollments as $i => $enr): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td class="fw-semibold"><?= e($enr['full_name']) ?></td>
                <td><code><?= e($enr['registration_number']) ?></code></td>
                <td><span class="badge bg-primary"><?= e($enr['course_code']) ?></span>
                    <span class="small"><?= e($enr['course_title']) ?></span></td>
                <td><?= (int)$enr['semester'] ?></td>
                <td><span class="badge bg-<?= $enr['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e(ucfirst($enr['status'])) ?></span></td>
                <td class="text-end">
                  <form method="post" class="d-inline" onsubmit="return confirm('Remove <?= e(addslashes($enr['full_name'])) ?> from <?= e(addslashes($enr['course_code'])) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="enrollment_id" value="<?= (int)$enr['id'] ?>">
                    <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php render_footer(); ?>
