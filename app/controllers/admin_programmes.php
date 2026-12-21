<?php
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $prog = $id ? one('SELECT id, name, code FROM programmes WHERE id = ?', [$id]) : null;
        if (!$prog) {
            flash('Programme not found.', 'danger');
        } elseif ((int)(one('SELECT COUNT(*) c FROM students WHERE programme_id = ?', [$id])['c'] ?? 0) > 0) {
            flash("Cannot delete '{$prog['name']}': students are enrolled in this programme.", 'danger');
        } else {
            q('DELETE FROM programmes WHERE id = ?', [$id]);
            log_activity('PROGRAMME_DELETED', "Deleted programme {$prog['name']} ({$prog['code']})");
            flash("Programme '{$prog['name']}' deleted successfully.", 'success');
        }
        redirect('admin_programmes');
        exit;
    }

    // create / update
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $deptId = (int)($_POST['department'] ?? 0);
    $semesters = (int)($_POST['total_semesters'] ?? 8);

    if ($name === '' || $code === '' || !$deptId) {
        flash('Please fill in all required fields.', 'danger');
    } elseif ($semesters < 1 || $semesters > 12) {
        flash('Total semesters must be between 1 and 12.', 'danger');
    } elseif (!one('SELECT id FROM departments WHERE id = ?', [$deptId])) {
        flash('Selected department does not exist.', 'danger');
    } elseif (one('SELECT id FROM programmes WHERE UPPER(code) = ? AND id <> ?', [$code, $id])) {
        flash('A programme with this code already exists.', 'danger');
    } elseif ($action === 'update' && $id) {
        if (!one('SELECT id FROM programmes WHERE id = ?', [$id])) {
            flash('Programme not found.', 'danger');
        } else {
            q('UPDATE programmes SET department_id = ?, name = ?, code = ?, total_semesters = ? WHERE id = ?',
              [$deptId, $name, $code, $semesters, $id]);
            log_activity('PROGRAMME_UPDATED', "Updated programme $name ($code)");
            flash("Programme '$name' updated successfully!", 'success');
        }
    } else {
        q('INSERT INTO programmes (department_id, name, code, total_semesters) VALUES (?, ?, ?, ?)',
          [$deptId, $name, $code, $semesters]);
        log_activity('PROGRAMME_CREATED', "Created programme $name ($code)");
        flash("Programme '$name' created successfully!", 'success');
    }
    redirect('admin_programmes');
    exit;
}

$edit = null;
if (!empty($_GET['edit'])) {
    $edit = one('SELECT id, department_id, name, code, total_semesters FROM programmes WHERE id = ?', [(int)$_GET['edit']]);
    if (!$edit) {
        flash('Programme not found.', 'danger');
        redirect('admin_programmes');
        exit;
    }
}

$departments = all('SELECT id, name, code FROM departments ORDER BY name');
$programmes = all(
    'SELECT p.id, p.name, p.code, p.total_semesters, d.name AS dept_name,
            (SELECT COUNT(*) FROM students s WHERE s.programme_id = p.id) AS student_count
       FROM programmes p JOIN departments d ON d.id = p.department_id
      ORDER BY p.name'
);

render_header('Manage Programmes');
?>
<div class="container py-4">
  <h2 class="fw-bold mb-3">Manage Programmes</h2>
  <div class="row g-3">
    <div class="col-lg-4">
      <form method="post" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <h5 class="fw-bold"><?= $edit ? 'Edit Programme' : 'Add Programme' ?></h5>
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
          <label class="form-label">Name *</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. BS Information Technology" value="<?= e($edit['name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Code *</label>
          <input type="text" name="code" class="form-control" placeholder="e.g. BSIT, BSCS" value="<?= e($edit['code'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Total Semesters *</label>
          <input type="number" name="total_semesters" min="1" max="12" value="<?= (int)($edit['total_semesters'] ?? 8) ?>" class="form-control" required>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Create' ?> Programme</button>
          <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin_programmes')) ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header fw-bold d-flex justify-content-between">
          <span>Programmes</span><span class="badge bg-secondary"><?= count($programmes) ?> Total</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Semesters</th><th>Students</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$programmes): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">No programmes yet.</td></tr>
            <?php else: foreach ($programmes as $pr): ?>
              <tr>
                <td><span class="badge bg-secondary"><?= e($pr['code']) ?></span></td>
                <td class="fw-bold"><?= e($pr['name']) ?></td>
                <td><?= e($pr['dept_name']) ?></td>
                <td><?= (int)$pr['total_semesters'] ?> Semesters</td>
                <td><span class="badge bg-primary"><?= (int)$pr['student_count'] ?> Students</span></td>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin_programmes', ['edit' => $pr['id']])) ?>">Edit</a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete programme <?= e(addslashes($pr['name'])) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$pr['id'] ?>">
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
