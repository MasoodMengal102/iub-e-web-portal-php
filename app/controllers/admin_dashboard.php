<?php
require_role('admin');

// Toggle marks lock (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['action'] ?? '') === 'toggle_lock') {
        $marksId = (int)($_POST['marks_id'] ?? 0);
        $mark = one(
            'SELECT m.id, m.is_locked, u.full_name, c.course_code
               FROM marks m
               JOIN students s ON s.id = m.student_id
               JOIN users u    ON u.id = s.user_id
               JOIN courses c  ON c.id = m.course_id
              WHERE m.id = ?',
            [$marksId]
        );
        if ($mark) {
            $newLock = empty($mark['is_locked']) ? 1 : 0;
            q('UPDATE marks SET is_locked = ? WHERE id = ?', [$newLock, $marksId]);
            $word = $newLock ? 'locked' : 'unlocked';
            log_activity('MARKS_LOCK_TOGGLED', "Admin $word marks for {$mark['full_name']} in {$mark['course_code']}");
            flash("Marks for {$mark['full_name']} are now $word.", 'success');
        } else {
            flash('Marks record not found.', 'danger');
        }
    }
    redirect('admin_dashboard');
    exit;
}

$count = static fn(string $sql): int => (int)(one($sql)['c'] ?? 0);

$stats = [
    ['label' => 'Total Users',          'value' => $count('SELECT COUNT(*) c FROM users'),                                        'class' => 'primary',   'page' => 'admin_users'],
    ['label' => 'Students',             'value' => $count('SELECT COUNT(*) c FROM students'),                                     'class' => 'success',   'page' => 'admin_users', 'params' => ['role' => 'student']],
    ['label' => 'Teachers',             'value' => $count('SELECT COUNT(*) c FROM teachers'),                                     'class' => 'secondary', 'page' => 'admin_users', 'params' => ['role' => 'teacher']],
    ['label' => 'Courses',              'value' => $count('SELECT COUNT(*) c FROM courses'),                                      'class' => 'dark',      'page' => 'admin_courses'],
    ['label' => 'Departments',          'value' => $count('SELECT COUNT(*) c FROM departments'),                                  'class' => 'info',      'page' => 'admin_departments'],
    ['label' => 'Pending Registrations','value' => $count("SELECT COUNT(*) c FROM users WHERE status = 'pending'"),               'class' => 'warning',   'page' => 'admin_pending'],
    ['label' => 'Active Enrollments',   'value' => $count("SELECT COUNT(*) c FROM enrollments WHERE status = 'active'"),          'class' => 'success',   'page' => 'admin_enrollments'],
    ['label' => 'Locked Marks',         'value' => $count('SELECT COUNT(*) c FROM marks WHERE is_locked = 1'),                    'class' => 'danger',    'page' => 'admin_dashboard'],
];

$recentLogs = all(
    'SELECT l.action, l.details, l.ip_address, l.`timestamp` AS created_at, u.full_name
       FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
      ORDER BY l.id DESC LIMIT 10'
);
$pendingUsers = all(
    "SELECT id, full_name, email, role, registration_number FROM users
      WHERE status = 'pending' ORDER BY id DESC LIMIT 5"
);
$marksList = all(
    'SELECT m.id, m.total_marks, m.grade, m.semester, m.is_locked,
            u.full_name, u.registration_number, c.course_code, c.course_title
       FROM marks m
       JOIN students s ON s.id = m.student_id
       JOIN users u    ON u.id = s.user_id
       JOIN courses c  ON c.id = m.course_id
      ORDER BY m.is_locked DESC, m.id DESC LIMIT 50'
);

render_header('Admin Dashboard');
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Admin Dashboard</h2>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-primary" href="<?= e(url('admin_add_student')) ?>">Add Student</a>
      <a class="btn btn-outline-primary" href="<?= e(url('admin_add_teacher')) ?>">Add Teacher</a>
      <a class="btn btn-warning" href="<?= e(url('admin_pending')) ?>">Approvals (<?= (int)$stats[5]['value'] ?>)</a>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <?php foreach ($stats as $s): ?>
      <div class="col-6 col-md-3">
        <a class="text-decoration-none" href="<?= e(url($s['page'], $s['params'] ?? [])) ?>">
          <div class="card shadow-sm h-100"><div class="card-body">
            <h3 class="fw-bold mb-0 text-<?= e($s['class']) ?>"><?= (int)$s['value'] ?></h3>
            <small class="text-muted"><?= e($s['label']) ?></small>
          </div></div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-header fw-bold d-flex justify-content-between">
          <span>Pending Registrations</span>
          <a href="<?= e(url('admin_pending')) ?>">View all</a>
        </div>
        <div class="card-body">
          <?php if (!$pendingUsers): ?>
            <p class="text-muted mb-0">No pending registrations.</p>
          <?php else: foreach ($pendingUsers as $p): ?>
            <div class="d-flex justify-content-between border-bottom py-2">
              <div>
                <div class="fw-semibold"><?= e($p['full_name']) ?></div>
                <small class="text-muted"><?= e($p['email']) ?></small>
              </div>
              <div class="text-end">
                <span class="badge bg-secondary"><?= e(ucfirst($p['role'])) ?></span>
                <div><code><?= e($p['registration_number']) ?></code></div>
              </div>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-header fw-bold d-flex justify-content-between">
          <span>Recent Activity</span>
          <a href="<?= e(url('admin_logs')) ?>">View logs</a>
        </div>
        <div class="card-body">
          <?php if (!$recentLogs): ?>
            <p class="text-muted mb-0">No activity recorded yet.</p>
          <?php else: foreach ($recentLogs as $log): ?>
            <div class="border-bottom py-2">
              <span class="badge bg-secondary"><?= e($log['action']) ?></span>
              <small class="text-muted"><?= e($log['created_at']) ?></small>
              <div class="small"><?= e($log['details']) ?></div>
              <small class="text-muted">Actor: <strong><?= e($log['full_name'] ?? 'System') ?></strong>
              <?php if (!empty($log['ip_address'])): ?> &bull; IP: <?= e($log['ip_address']) ?><?php endif; ?></small>
            </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header fw-bold">Marks Lock Management <small class="text-muted fw-normal">(latest 50, locked first)</small></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Student</th><th>Course</th><th>Semester</th><th>Total</th><th>Grade</th><th>Status</th><th class="text-end">Action</th></tr></thead>
        <tbody>
        <?php if (!$marksList): ?>
          <tr><td colspan="7" class="text-center text-muted py-3">No marks records yet.</td></tr>
        <?php else: foreach ($marksList as $m): ?>
          <tr>
            <td><div class="fw-semibold"><?= e($m['full_name']) ?></div><code><?= e($m['registration_number']) ?></code></td>
            <td><span class="badge bg-primary"><?= e($m['course_code']) ?></span> <?= e($m['course_title']) ?></td>
            <td><?= (int)$m['semester'] ?></td>
            <td><?= e($m['total_marks']) ?></td>
            <td><?= e($m['grade'] ?? '-') ?></td>
            <td><?php if (!empty($m['is_locked'])): ?><span class="badge bg-danger">Locked</span><?php else: ?><span class="badge bg-success">Unlocked</span><?php endif; ?></td>
            <td class="text-end">
              <form method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_lock">
                <input type="hidden" name="marks_id" value="<?= (int)$m['id'] ?>">
                <button class="btn btn-sm <?= !empty($m['is_locked']) ? 'btn-outline-success' : 'btn-outline-danger' ?>" type="submit">
                  <?= !empty($m['is_locked']) ? 'Unlock' : 'Lock' ?>
                </button>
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
