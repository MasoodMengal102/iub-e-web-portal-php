<?php
require_role('admin');

$actionFilter = trim($_GET['action'] ?? '');
$p = max(1, (int)($_GET['p'] ?? 1)); // 'p', not 'page' (router param)
$perPage = 25;
$cap = 200; // only the latest 200 logs are browsable

$where = '';
$params = [];
if ($actionFilter !== '') {
    $where = 'WHERE l.action LIKE ?';
    $params[] = '%' . $actionFilter . '%';
}

$total = min($cap, (int)(one("SELECT COUNT(*) c FROM activity_logs l $where", $params)['c'] ?? 0));
$pages = max(1, (int)ceil($total / $perPage));
$p = min($p, $pages);
$offset = ($p - 1) * $perPage;
$limit = min($perPage, max(0, $cap - $offset));

$logs = $limit > 0 ? all(
    "SELECT l.id, l.action, l.details, l.ip_address, l.`timestamp` AS created_at, u.full_name
       FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
       $where ORDER BY l.id DESC LIMIT $limit OFFSET $offset",
    $params
) : [];

render_header('System Logs');
?>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h2 class="fw-bold mb-0">System Activity Logs</h2>
    <span class="text-muted small">Showing latest <?= $total ?> log(s)</span>
  </div>

  <form method="get" class="card card-body shadow-sm mb-3">
    <input type="hidden" name="page" value="admin_logs">
    <div class="row g-2">
      <div class="col-md-8">
        <input type="text" name="action" value="<?= e($actionFilter) ?>" class="form-control"
               placeholder="Filter by action, e.g. USER_APPROVED, COURSE_CREATED...">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-primary flex-grow-1" type="submit">Filter</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin_logs')) ?>">Reset</a>
      </div>
    </div>
  </form>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Details</th><th>IP Address</th></tr></thead>
        <tbody>
        <?php if (!$logs): ?>
          <tr><td colspan="5" class="text-center text-muted py-3">No log entries found.</td></tr>
        <?php else: foreach ($logs as $log): ?>
          <tr>
            <td class="small text-nowrap"><?= e($log['created_at']) ?></td>
            <td class="fw-semibold"><?= e($log['full_name'] ?? 'System') ?></td>
            <td><span class="badge bg-secondary"><?= e($log['action']) ?></span></td>
            <td class="small"><?= e($log['details']) ?></td>
            <td class="small"><?= e($log['ip_address'] ?? '-') ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($pages > 1): ?>
  <nav class="mt-3"><ul class="pagination justify-content-center">
    <li class="page-item <?= $p <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e(url('admin_logs', array_filter(['action' => $actionFilter, 'p' => $p - 1]))) ?>">Previous</a></li>
    <li class="page-item disabled"><span class="page-link">Page <?= $p ?> of <?= $pages ?></span></li>
    <li class="page-item <?= $p >= $pages ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= e(url('admin_logs', array_filter(['action' => $actionFilter, 'p' => $p + 1]))) ?>">Next</a></li>
  </ul></nav>
  <?php endif; ?>
</div>
<?php render_footer(); ?>
