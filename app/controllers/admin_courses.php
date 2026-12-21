<?php
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $course = $id ? one('SELECT id, course_code FROM courses WHERE id = ?', [$id]) : null;
        if (!$course) {
            flash('Course not found.', 'danger');
        } else {
            $pdo = db();
            try {
                $pdo->beginTransaction();
                q('DELETE FROM attendance       WHERE course_id = ?', [$id]);
                q('DELETE FROM marks            WHERE course_id = ?', [$id]);
                q('DELETE FROM enrollments      WHERE course_id = ?', [$id]);
                q('DELETE FROM course_resources WHERE course_id = ?', [$id]);
                q('DELETE FROM courses          WHERE id = ?', [$id]);
                $pdo->commit();
                log_activity('COURSE_DELETED', "Deleted course {$course['course_code']}");
                flash("Course {$course['course_code']} deleted successfully.", 'success');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                flash('Could not delete this course: ' . $ex->getMessage(), 'danger');
            }
        }
        redirect('admin_courses');
        exit;
    }

    // create / update (assign teacher here too)
    $id = (int)($_POST['id'] ?? 0);
    $code = strtoupper(trim($_POST['course_code'] ?? ''));
    $title = trim($_POST['course_title'] ?? '');
    $creditHours = (int)($_POST['credit_hours'] ?? 3);
    $deptId = (int)($_POST['department'] ?? 0);
    $semester = (int)($_POST['semester'] ?? 1);
    $teacherId = (int)($_POST['teacher'] ?? 0) ?: null;
    $description = trim($_POST['description'] ?? '');

    if ($code === '' || $title === '' || !$deptId) {
        flash('Course code, title, and department are required.', 'danger');
    } elseif ($creditHours < 1 || $creditHours > 6) {
        flash('Credit hours must be between 1 and 6.', 'danger');
    } elseif ($semester < 1 || $semester > 8) {
        flash('Semester must be between 1 and 8.', 'danger');
    } elseif (!one('SELECT id FROM departments WHERE id = ?', [$deptId])) {
        flash('Selected department does not exist.', 'danger');
    } elseif ($teacherId && !one('SELECT id FROM teachers WHERE id = ?', [$teacherId])) {
        flash('Selected teacher does not exist.', 'danger');
    } elseif (one('SELECT id FROM courses WHERE UPPER(course_code) = ? AND id <> ?', [$code, $id])) {
        flash("Course code $code is already registered.", 'danger');
    } elseif ($action === 'update' && $id) {
        if (!one('SELECT id FROM courses WHERE id = ?', [$id])) {
            flash('Course not found.', 'danger');
        } else {
            q('UPDATE courses SET course_code = ?, course_title = ?, credit_hours = ?, department_id = ?,
                                  semester = ?, teacher_id = ?, description = ? WHERE id = ?',
              [$code, $title, $creditHours, $deptId, $semester, $teacherId, $description, $id]);
            log_activity('COURSE_UPDATED', "Updated course $code - $title");
            flash("Course '$code - $title' updated successfully!", 'success');
        }
    } else {
        q('INSERT INTO courses (course_code, course_title, credit_hours, department_id, semester, teacher_id, description)
           VALUES (?, ?, ?, ?, ?, ?, ?)',
          [$code, $title, $creditHours, $deptId, $semester, $teacherId, $description]);
        log_activity('COURSE_CREATED', "Created course $code - $title");
        flash("Course '$code - $title' created successfully!", 'success');
    }
    redirect('admin_courses');
    exit;
}

$edit = null;
if (!empty($_GET['edit'])) {
    $edit = one(
        'SELECT id, course_code, course_title, credit_hours, department_id, semester, teacher_id, description
           FROM courses WHERE id = ?',
        [(int)$_GET['edit']]
    );
    if (!$edit) {
        flash('Course not found.', 'danger');
        redirect('admin_courses');
        exit;
    }
}

$departments = all('SELECT id, name, code FROM departments ORDER BY name');
$teachers = all(
    "SELECT t.id, u.full_name, u.registration_number
       FROM teachers t JOIN users u ON u.id = t.user_id
      WHERE u.status = 'active' ORDER BY u.full_name"
);
$courses = all(
    'SELECT c.id, c.course_code, c.course_title, c.credit_hours, c.semester,
            d.code AS dept_code, tu.full_name AS teacher_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS enrolled_count
       FROM courses c
       JOIN departments d ON d.id = c.department_id
       LEFT JOIN teachers t ON t.id = c.teacher_id
       LEFT JOIN users tu ON tu.id = t.user_id
      ORDER BY c.semester, c.course_code'
);

render_header('Manage Courses');
?>
<div class="container py-4">
  <h2 class="fw-bold mb-3">Manage Courses</h2>
  <div class="row g-3">
    <div class="col-lg-4">
      <form method="post" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <h5 class="fw-bold"><?= $edit ? 'Edit Course' : 'Add Course' ?></h5>
        <div class="mb-3">
          <label class="form-label">Course Code *</label>
          <input type="text" name="course_code" class="form-control" placeholder="e.g. IT-1101, CS-2201" value="<?= e($edit['course_code'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Course Title *</label>
          <input type="text" name="course_title" class="form-control" placeholder="e.g. Object Oriented Programming" value="<?= e($edit['course_title'] ?? '') ?>" required>
        </div>
        <div class="row">
          <div class="col-6 mb-3">
            <label class="form-label">Credit Hours *</label>
            <input type="number" name="credit_hours" min="1" max="6" value="<?= (int)($edit['credit_hours'] ?? 3) ?>" class="form-control" required>
          </div>
          <div class="col-6 mb-3">
            <label class="form-label">Semester *</label>
            <input type="number" name="semester" min="1" max="8" value="<?= (int)($edit['semester'] ?? 1) ?>" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Department *</label>
          <select name="department" class="form-select" required>
            <option value="">Select department</option>
            <?php foreach ($departments as $d): ?>
              <option value="<?= (int)$d['id'] ?>" <?= $edit && (int)$edit['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?> (<?= e($d['code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Assign Teacher</label>
          <select name="teacher" class="form-select">
            <option value="">— Not assigned —</option>
            <?php foreach ($teachers as $t): ?>
              <option value="<?= (int)$t['id'] ?>" <?= $edit && (int)($edit['teacher_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?> (<?= e($t['registration_number']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" rows="3" class="form-control" placeholder="Optional course description..."><?= e($edit['description'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Create' ?> Course</button>
          <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin_courses')) ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header fw-bold d-flex justify-content-between">
          <span>Courses</span><span class="badge bg-secondary"><?= count($courses) ?> Courses</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Title</th><th>Cr</th><th>Sem</th><th>Dept</th><th>Teacher</th><th>Enrolled</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$courses): ?>
              <tr><td colspan="8" class="text-center text-muted py-3">No courses yet.</td></tr>
            <?php else: foreach ($courses as $c): ?>
              <tr>
                <td><span class="badge bg-primary"><?= e($c['course_code']) ?></span></td>
                <td class="fw-bold"><?= e($c['course_title']) ?></td>
                <td><?= (int)$c['credit_hours'] ?> Cr</td>
                <td><?= (int)$c['semester'] ?></td>
                <td class="small"><?= e($c['dept_code']) ?></td>
                <td class="small"><?= e($c['teacher_name'] ?? 'Not assigned') ?></td>
                <td><span class="badge bg-secondary"><?= (int)$c['enrolled_count'] ?> Students</span></td>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin_courses', ['edit' => $c['id']])) ?>">Edit</a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete <?= e(addslashes($c['course_code'])) ?>? Associated marks and attendance will be removed.')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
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
