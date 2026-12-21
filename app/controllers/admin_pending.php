<?php
require_role('admin');
$me = current_user();

// Delete a user plus dependent rows (FK cascades are not assumed).
function admin_pending_delete_cascade(int $userId): void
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
                admin_pending_delete_cascade($userId);
                log_activity('USER_REJECTED', "Admin rejected registration for {$user['full_name']} ({$user['registration_number']})");
                flash("Registration for {$user['full_name']} ({$user['registration_number']}) was rejected and removed.", 'warning');
            } catch (Throwable $ex) {
                flash('Could not reject this registration: ' . $ex->getMessage(), 'danger');
            }
        }
    } else {
        flash('Unknown action.', 'danger');
    }
    redirect('admin_pending');
    exit;
}

$pending = all(
    "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.registration_number, d.name AS dept_name
       FROM users u LEFT JOIN departments d ON d.id = u.department_id
      WHERE u.status = 'pending' ORDER BY u.id DESC"
);

render_header('Pending Registrations');
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h2 class="fw-bold mb-0">Pending Registrations</h2>
    <span class="badge bg-warning text-dark px-3 py-2"><?= count($pending) ?> Applications</span>
  </div>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Name</th><th>Role</th><th>Reg / Employee ID</th><th>Department</th><th>Phone</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php if (!$pending): ?>
          <tr><td colspan="6" class="text-center text-muted py-3">No pending registrations. All caught up!</td></tr>
        <?php else: foreach ($pending as $u): ?>
          <tr>
            <td><div class="fw-bold"><?= e($u['full_name']) ?></div><small class="text-muted"><?= e($u['email']) ?></small></td>
            <td><span class="badge bg-secondary"><?= e(ucfirst($u['role'])) ?></span></td>
            <td><code><?= e($u['registration_number']) ?></code></td>
            <td><?= e($u['dept_name'] ?? 'Not specified') ?></td>
            <td><?= e($u['phone']) ?></td>
            <td class="text-end text-nowrap">
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm btn-success" type="submit">Approve</button>
              </form>
              <form method="post" class="d-inline" onsubmit="return confirm('Reject and remove <?= e(addslashes($u['full_name'])) ?>?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php render_footer(); ?>
