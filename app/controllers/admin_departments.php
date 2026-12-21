<?php
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $dept = $id ? one('SELECT id, name, code FROM departments WHERE id = ?', [$id]) : null;
        if (!$dept) {
            flash('Department not found.', 'danger');
        } else {
            // Protect departments still in use.
            $inUse = (int)(one('SELECT COUNT(*) c FROM programmes WHERE department_id = ?', [$id])['c'] ?? 0)
                   + (int)(one('SELECT COUNT(*) c FROM courses    WHERE department_id = ?', [$id])['c'] ?? 0)
                   + (int)(one('SELECT COUNT(*) c FROM users      WHERE department_id = ?', [$id])['c'] ?? 0);
            if ($inUse > 0) {
                flash("Cannot delete '{$dept['name']}': it is still used by programmes, courses or users.", 'danger');
            } else {
                q('DELETE FROM departments WHERE id = ?', [$id]);
                log_activity('DEPARTMENT_DELETED', "Deleted department {$dept['name']} ({$dept['code']})");
                flash("Department '{$dept['name']}' deleted successfully.", 'success');
            }
        }
        redirect('admin_departments');
        exit;
    }

    // create / update
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || $code === '') {
        flash('Name and code are required.', 'danger');
    } elseif (one('SELECT id FROM departments WHERE (LOWER(name) = LOWER(?) OR UPPER(code) = ?) AND id <> ?', [$name, $code, $id])) {
        flash('A department with this name or code already exists.', 'danger');
    } elseif ($action === 'update' && $id) {
        if (!one('SELECT id FROM departments WHERE id = ?', [$id])) {
            flash('Department not found.', 'danger');
        } else {
            q('UPDATE departments SET name = ?, code = ?, description = ? WHERE id = ?', [$name, $code, $description, $id]);
            log_activity('DEPARTMENT_UPDATED', "Updated department $name ($code)");
            flash("Department '$name' updated successfully!", 'success');
        }
    } else {
        q('INSERT INTO departments (name, code, description) VALUES (?, ?, ?)', [$name, $code, $description]);
        log_activity('DEPARTMENT_CREATED', "Created department $name ($code)");
        flash("Department '$name' created successfully!", 'success');
    }
    redirect('admin_departments');
    exit;
}

$edit = null;
if (!empty($_GET['edit'])) {
    $edit = one('SELECT id, name, code, description FROM departments WHERE id = ?', [(int)$_GET['edit']]);
    if (!$edit) {
        flash('Department not found.', 'danger');
        redirect('admin_departments');
        exit;
    }
}

$departments = all(
    'SELECT d.id, d.name, d.code, d.description,
            (SELECT COUNT(*) FROM programmes p WHERE p.department_id = d.id) AS prog_count,
            (SELECT COUNT(*) FROM courses c    WHERE c.department_id = d.id) AS course_count,
            (SELECT COUNT(*) FROM users u      WHERE u.department_id = d.id) AS user_count
       FROM departments d ORDER BY d.name'
);

render_header('Manage Departments');
?>
<div class="container py-4">
  <h2 class="fw-bold mb-3">Manage Departments</h2>
  <div class="row g-3">
    <div class="col-lg-4">
      <form method="post" class="card card-body shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <h5 class="fw-bold"><?= $edit ? 'Edit Department' : 'Add Department' ?></h5>
        <div class="mb-3">
          <label class="form-label">Name *</label>
          <input type="text" name="name" class="form-control" placeholder="e.g. Department of Information Technology" value="<?= e($edit['name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Code *</label>
          <input type="text" name="code" class="form-control" placeholder="e.g. IT, CS, SE" value="<?= e($edit['code'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" rows="3" class="form-control" placeholder="Brief department description..."><?= e($edit['description'] ?? '') ?></textarea>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-primary" type="submit"><?= $edit ? 'Update' : 'Create' ?> Department</button>
          <?php if ($edit): ?><a class="btn btn-outline-secondary" href="<?= e(url('admin_departments')) ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header fw-bold d-flex justify-content-between">
          <span>Departments</span><span class="badge bg-secondary"><?= count($departments) ?> Total</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Programmes</th><th>Courses</th><th>Users</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php if (!$departments): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">No departments yet.</td></tr>
            <?php else: foreach ($departments as $d): ?>
              <tr>
                <td><span class="badge bg-primary"><?= e($d['code']) ?></span></td>
                <td><div class="fw-bold"><?= e($d['name']) ?></div>
                    <?php if (!empty($d['description'])): ?><small class="text-muted"><?= e($d['description']) ?></small><?php endif; ?></td>
                <td><?= (int)$d['prog_count'] ?></td>
                <td><?= (int)$d['course_count'] ?></td>
                <td><?= (int)$d['user_count'] ?></td>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin_departments', ['edit' => $d['id']])) ?>">Edit</a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete department <?= e(addslashes($d['name'])) ?>?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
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
