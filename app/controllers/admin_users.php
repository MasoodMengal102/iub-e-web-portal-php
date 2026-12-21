<?php
require_role('admin');
$me = current_user();

// Delete a user plus dependent rows (FK cascades are not assumed).
function admin_users_delete_cascade(int $userId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $student = one('SELECT id FROM students WHERE user_id = ?', [$userId]);
        if ($student) {
            q('DELETE FROM attendance  WHERE student_id = ?', [$student['id']]);
            q('DELETE FROM marks       WHERE student_id = ?', [$student['id']]);
            q('DELETE FROM enrollments WHERE student_id = ?', [$student['id']]);
            q('DELETE FROM students    WHERE id = ?', [$student['id']]);
        }
        $teacher = one('SELECT id FROM teachers WHERE user_id = ?', [$userId]);
        if ($teacher) {
            q('UPDATE courses SET teacher_id = NULL WHERE teacher_id = ?', [$teacher['id']]);
            q('DELETE FROM teachers WHERE id = ?', [$teacher['id']]);
        }
        q('UPDATE activity_logs SET user_id = NULL WHERE user_id = ?', [$userId]);
        q('DELETE FROM users WHERE id = ?', [$userId]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

$roleFilter   = in_array($_GET['role'] ?? '', ['student', 'teacher', 'admin'], true) ? $_GET['role'] : '';
$statusFilter = in_array($_GET['status'] ?? '', ['pending', 'active', 'inactive'], true) ? $_GET['status'] : '';
$search       = trim($_GET['q'] ?? '');
$p            = max(1, (int)($_GET['p'] ?? 1)); // 'p', not 'page' (router param)
$backParams   = array_filter(['role' => $roleFilter, 'status' => $statusFilter, 'q' => $search, 'p' => $p > 1 ? $p : '']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);
    $user   = $userId ? one('SELECT id, full_name, registration_number, status FROM users WHERE id = ?', [$userId]) : null;

    if (!$user) {
        flash('User not found.', 'danger');
    } elseif ($action === 'approve') {
        q("UPDATE users SET status = 'active' WHERE id = ?", [$userId]);
        log_activity('USER_APPROVED', "Admin approved registration for {$user['full_name']} ({$user['registration_number']})");
        flash("User {$user['full_name']} has been approved and activated.", 'success');
    } elseif ($action === 'reject') {
        if ($userId === (int)$me['id']) {
            flash('You cannot reject your own administrative account.', 'danger');
        } else {
            try {
                admin_users_delete_cascade($userId);
                log_activity('USER_REJECTED', "Admin rejected registration for {$user['full_name']} ({$user['registration_number']})");
                flash("Registration for {$user['full_name']} ({$user['registration_number']}) was rejected and removed.", 'warning');
            } catch (Throwable $ex) {
                flash('Could not reject this user: ' . $ex->getMessage(), 'danger');
            }
        }
    } elseif ($action === 'toggle') {
        if ($userId === (int)$me['id']) {
            flash('You cannot deactivate your own administrative account.', 'danger');
        } else {
            $newStatus = $user['status'] === 'active' ? 'inactive' : 'active';
            $word = $newStatus === 'active' ? 'activated' : 'deactivated';
            q('UPDATE users SET status = ? WHERE id = ?', [$newStatus, $userId]);
            log_activity('USER_STATUS_TOGGLED', "Admin $word user {$user['full_name']}");
            flash("User {$user['full_name']} has been $word.", 'success');
        }
    } elseif ($action === 'delete') {
        if ($userId === (int)$me['id']) {
            flash('You cannot delete your own administrative account.', 'danger');
        } else {
            try {
                admin_users_delete_cascade($userId);
                log_activity('USER_DELETED', "Admin deleted user {$user['full_name']} ({$user['registration_number']})");
                flash("User {$user['full_name']} and associated records have been permanently deleted.", 'success');
            } catch (Throwable $ex) {
                flash('Could not delete this user: ' . $ex->getMessage(), 'danger');
            }
        }
    } else {
        flash('Unknown action.', 'danger');
    }
    // Preserve filters sent back with the form, if any.
    $keep = array_filter([
        'role'   => in_array($_POST['role'] ?? '', ['student', 'teacher', 'admin'], true) ? $_POST['role'] : '',
        'status' => in_array($_POST['status'] ?? '', ['pending', 'active', 'inactive'], true) ? $_POST['status'] : '',
        'q'      => trim($_POST['q'] ?? ''),
        'p'      => max(1, (int)($_POST['p'] ?? 1)) > 1 ? (int)$_POST['p'] : '',
    ]);
    redirect('admin_users', $keep);
    exit;
}

$where = [];
$params = [];
if ($roleFilter !== '')   { $where[] = 'u.role = ?';   $params[] = $roleFilter; }
if ($statusFilter !== '') { $where[] = 'u.status = ?'; $params[] = $statusFilter; }
if ($search !== '') {
    $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR u.registration_number LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 15;
$total = (int)(one("SELECT COUNT(*) c FROM users u $whereSql", $params)['c'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));
$p = min($p, $pages);
$users = all(
    "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.registration_number,
            d.code AS dept_code, d.name AS dept_name
       FROM users u LEFT JOIN departments d ON d.id = u.department_id
       $whereSql ORDER BY u.id DESC LIMIT $perPage OFFSET " . (($p - 1) * $perPage),
    $params
);

$statusBadge = ['active' => 'success', 'pending' => 'warning', 'inactive' => 'secondary'];

render_header('Manage Users');
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h2 class="fw-bold mb-0">Manage Users</h2>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="<?= e(url('admin_add_student')) ?>">Add Student</a>
      <a class="btn btn-outline-primary" href="<?= e(url('admin_add_teacher')) ?>">Add Teacher</a>
      <a class="btn btn-warning" href="<?= e(url('admin_pending')) ?>">Pending</a>
    </div>
  </div>

  <form method="get" class="card card-body shadow-sm mb-3">
    <input type="hidden" name="page" value="admin_users">
    <div class="row g-2">
      <div class="col-md-5"><input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Search by Name, Email, or Roll/Employee ID..."></div>
      <div class="col-md-3">
        <select name="role" class="form-select">
          <option value="">All Roles</option>
          <?php foreach (['student', 'teacher', 'admin'] as $r): ?>
            <option value="<?= $r ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select">
          <option value="">All Statuses</option>
          <?php foreach (['pending', 'active', 'inactive'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit">Filter</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin_users')) ?>">Reset</a>
      </div>
    </div>
  </form>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>#</th><th>Name</th><th>Reg / Employee ID</th><th>Email</th><th>Role</th><th>Dept</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php if (!$users): ?>
          <tr><td colspan="8" class="text-center text-muted py-3">No users match your filters.</td></tr>
        <?php else: foreach ($users as $i => $u): $isSelf = (int)$u['id'] === (int)$me['id']; ?>
          <tr>
            <td><?= ($p - 1) * $perPage + $i + 1 ?></td>
            <td class="fw-semibold"><?= e($u['full_name']) ?><?php if ($isSelf): ?> <span class="badge bg-info">You</span><?php endif; ?></td>
            <td><code><?= e($u['registration_number']) ?></code></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge bg-secondary"><?= e(ucfirst($u['role'])) ?></span></td>
            <td class="small"><?= e($u['dept_code'] ?? '-') ?></td>
            <td><span class="badge bg-<?= $statusBadge[$u['status']] ?? 'secondary' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
            <td class="text-end text-nowrap">
              <?php
              $btn = static function (string $action, string $label, string $class, string $confirm = '') use ($u, $roleFilter, $statusFilter, $search, $p): void {
                  echo '<form method="post" class="d-inline"'
                     . ($confirm !== '' ? ' onsubmit="return confirm(\'' . e(addslashes($confirm)) . '\')"' : '') . '>'
                     . csrf_field()
                     . '<input type="hidden" name="action" value="' . e($action) . '">'
                     . '<input type="hidden" name="user_id" value="' . (int)$u['id'] . '">'
                     . '<input type="hidden" name="role" value="' . e($roleFilter) . '">'
                     . '<input type="hidden" name="status" value="' . e($statusFilter) . '">'
                     . '<input type="hidden" name="q" value="' . e($search) . '">'
                     . '<input type="hidden" name="p" value="' . (int)$p . '">'
                     . '<button class="btn btn-sm ' . e($class) . '" type="submit">' . e($label) . '</button></form> ';
              };
              if ($u['status'] === 'pending') {
                  $btn('approve', 'Approve', 'btn-outline-success');
                  if (!$isSelf) $btn('reject', 'Reject', 'btn-outline-danger', "Reject and remove {$u['full_name']}?");
              } elseif (!$isSelf) {
                  $btn('toggle', $u['status'] === 'active' ? 'Deactivate' : 'Activate', 'btn-outline-warning');
              }
              if (!$isSelf) {
                  $btn('delete', 'Delete', 'btn-outline-danger', "Permanently delete {$u['full_name']} and related records?");
              }
              ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pages > 1): ?>
  <nav class="mt-3"><ul class="pagination justify-content-center">
    <li class="page-item <?= $p <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e(url('admin_users', array_merge($backParams, ['p' => $p - 1]))) ?>">Previous</a></li>
    <li class="page-item disabled"><span class="page-link">Page <?= $p ?> of <?= $pages ?> (<?= $total ?> users)</span></li>
    <li class="page-item <?= $p >= $pages ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e(url('admin_users', array_merge($backParams, ['p' => $p + 1]))) ?>">Next</a></li>
  </ul></nav>
  <?php endif; ?>
</div>
<?php render_footer(); ?>
