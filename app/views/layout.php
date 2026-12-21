<?php
/**
 * Page layout for the IUB & E Web Portal: Academia-style UI
 * (lavender background, white rounded shell, icon sidebar, top bar).
 *
 * Usage in a page:
 *   require_once __DIR__ . '/../includes/helpers.php'; // adjust path
 *   require_once __DIR__ . '/../includes/layout.php';
 *   render_header('Dashboard');
 *   ... page content ...
 *   render_footer();
 *
 * Logged-in users get the role sidebar (student / teacher / admin);
 * guests get a plain full-width container. Queued flash() messages are
 * displayed at the top of the content area.
 */

require_once __DIR__ . '/../models/helpers.php';

/** Sidebar links per role: [page, label, bootstrap-icon]. */
function iub_sidebar_links(string $role): array
{
    switch ($role) {
        case 'student':
            return [
                'heading' => 'Academic Portal',
                'links' => [
                    ['student_dashboard',     'Dashboard',           'bi-speedometer2'],
                    ['student_courses',       'Enrolled Courses',    'bi-journal-bookmark-fill'],
                    ['student_attendance',    'Attendance Records',  'bi-calendar-check-fill'],
                    ['student_results',       'Results & CGPA',      'bi-award-fill'],
                    ['student_announcements', 'Announcements',       'bi-megaphone-fill'],
                ],
            ];
        case 'teacher':
            return [
                'heading' => 'Faculty Tools',
                'links' => [
                    ['teacher_dashboard',     'Dashboard',               'bi-speedometer2'],
                    ['teacher_courses',       'Assigned Courses',        'bi-book-half'],
                    ['teacher_attendance',    'Mark Attendance',         'bi-check2-square'],
                    ['teacher_marks',         'Enter Marks & Grades',    'bi-pencil-square'],
                    ['teacher_announcements', 'Post Announcements',      'bi-broadcast'],
                ],
            ];
        case 'admin':
            return [
                'heading' => 'System Administration',
                'links' => [
                    ['admin_dashboard',    'Admin Dashboard',     'bi-speedometer2'],
                    ['admin_users',        'Manage Users',        'bi-people-fill'],
                    ['admin_pending',      'Pending Approvals',   'bi-person-check-fill'],
                    ['admin_add_student',  'Add Student',         'bi-person-plus-fill'],
                    ['admin_add_teacher',  'Add Teacher',         'bi-person-badge-fill'],
                    ['admin_departments',  'Departments',         'bi-building'],
                    ['admin_programmes',   'Programmes',          'bi-mortarboard'],
                    ['admin_courses',      'Course Catalog',      'bi-journal-code'],
                    ['admin_enrollments',  'Course Enrollments',  'bi-ui-checks'],
                    ['admin_logs',         'Activity Logs',       'bi-shield-lock-fill'],
                ],
            ];
        default:
            return ['heading' => '', 'links' => []];
    }
}

/** Pending-registration count for the admin badge (0 if unavailable). */
function iub_pending_count(): int
{
    try {
        $row = one("SELECT COUNT(*) AS c FROM users WHERE status = 'pending'");
        return (int)($row['c'] ?? 0);
    } catch (Throwable $ex) {
        return 0;
    }
}

/** Render queued flash messages as dismissible Bootstrap alerts. */
function render_flash(): void
{
    $messages = flash(); // returns and clears
    if (!$messages) {
        return;
    }
    $icons = [
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        'info'    => 'bi-info-circle-fill',
    ];
    echo '<div class="container-fluid px-0 mb-3">';
    foreach ($messages as $msg) {
        $type = $msg['type'] ?? 'info';
        if ($type === 'error') {
            $type = 'danger';
        }
        if (!isset($icons[$type])) {
            $type = 'info';
        }
        echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">'
            . '<div class="d-flex align-items-center">'
            . '<i class="bi ' . e($icons[$type]) . ' me-2 fs-5"></i>'
            . '<div>' . e($msg['message'] ?? '') . '</div>'
            . '</div>'
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
    echo '</div>';
}

/** Initials for the avatar circle, e.g. "Masood Mengal" -> "MM". */
function iub_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $ini = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $ini .= strtoupper(substr($part, 0, 1));
        }
    }
    return $ini !== '' ? $ini : '?';
}

function render_header(string $title = ''): void
{
    $user = current_user();
    $page = $_GET['page'] ?? '';
    $fullTitle = ($title !== '' ? $title . ' | ' : '')
        . 'IUB & E Web Portal | The Islamia University of Bahawalpur';
    $pending = ($user && ($user['role'] ?? '') === 'admin') ? iub_pending_count() : 0;
    $homePage = $user ? iub_dashboard_page($user['role'] ?? null) : 'landing';
    $menu = $user ? iub_sidebar_links($user['role'] ?? '') : ['heading' => '', 'links' => []];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title><?= e($fullTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="public/assets/css/custom.css">
</head>
<body class="<?= $user ? 'is-logged-in' : 'is-guest' ?>">
<?php if ($user): ?>
  <div class="app-shell">
    <aside class="sidebar" id="appSidebar" aria-label="Main navigation">
      <a class="brand" href="<?= e(url($homePage)) ?>">
        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="brand-text">
          <span class="brand-name">IUB Portal</span>
          <small>Islamia University Bahawalpur</small>
        </span>
      </a>
      <nav class="nav flex-column sidebar-nav">
        <?php if ($menu['heading'] !== ''): ?>
        <div class="sidebar-heading"><?= e($menu['heading']) ?></div>
        <?php endif; ?>
        <?php foreach ($menu['links'] as $link): ?>
        <a class="nav-link<?= $page === $link[0] ? ' active' : '' ?>" href="<?= e(url($link[0])) ?>">
          <i class="bi <?= e($link[2]) ?>"></i><span><?= e($link[1]) ?></span>
          <?php if ($link[0] === 'admin_pending' && $pending > 0): ?>
          <span class="badge sidebar-badge ms-auto"><?= e($pending) ?></span>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>
        <div class="sidebar-heading mt-4">User Account</div>
        <a class="nav-link<?= $page === 'profile' ? ' active' : '' ?>" href="<?= e(url('profile')) ?>">
          <i class="bi bi-person-gear"></i><span>Personal Profile</span>
        </a>
        <a class="nav-link nav-link-logout" href="<?= e(url('logout')) ?>">
          <i class="bi bi-box-arrow-right"></i><span>Sign Out</span>
        </a>
      </nav>
      <div class="sidebar-user">
        <span class="avatar-circle"><?= e(iub_initials($user['full_name'] ?? '')) ?></span>
        <span class="sidebar-user-meta">
          <strong><?= e($user['full_name'] ?? '') ?></strong>
          <small><?= e($user['registration_number'] ?? ucfirst($user['role'] ?? '')) ?></small>
        </span>
        <span class="role-pill"><?= e($user['role'] ?? '') ?></span>
      </div>
    </aside>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <div class="main-column">
      <header class="topbar">
        <button class="icon-btn d-lg-none" type="button" id="sidebarToggle" aria-label="Open navigation">
          <i class="bi bi-list"></i>
        </button>
        <div class="topbar-title">
          <h1><?= e($title !== '' ? $title : 'Dashboard') ?></h1>
          <p><?= e(ucfirst($user['role'] ?? '')) ?> Portal &middot; Department of Information Technology</p>
        </div>
        <div class="topbar-search" role="search">
          <i class="bi bi-search"></i>
          <input type="search" id="pageSearch" placeholder="Search this page…" aria-label="Search this page" autocomplete="off">
        </div>
        <?php if (($user['role'] ?? '') === 'admin' && $pending > 0): ?>
        <a class="icon-btn icon-btn-bell" href="<?= e(url('admin_pending')) ?>" title="Pending approvals" aria-label="Pending approvals">
          <i class="bi bi-bell"></i><span class="bell-dot"><?= e($pending) ?></span>
        </a>
        <?php else: ?>
        <a class="icon-btn" href="<?= e(url($homePage)) ?>" title="Dashboard" aria-label="Dashboard">
          <i class="bi bi-bell"></i>
        </a>
        <?php endif; ?>
        <div class="dropdown">
          <a class="topbar-profile dropdown-toggle" href="#" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="avatar-circle"><?= e(iub_initials($user['full_name'] ?? '')) ?></span>
            <span class="topbar-profile-meta d-none d-md-block">
              <strong><?= e($user['full_name'] ?? '') ?></strong>
              <small>ID: <?= e($user['registration_number'] ?? '—') ?></small>
            </span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end app-dropdown" aria-labelledby="userMenu">
            <li class="dropdown-header">
              <strong><?= e($user['full_name'] ?? '') ?></strong>
              <div class="text-muted small"><?= e($user['email'] ?? '') ?></div>
              <div class="text-muted small text-uppercase"><?= e($user['role'] ?? '') ?> &middot; <?= e($user['registration_number'] ?? '') ?></div>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url($homePage)) ?>"><i class="bi bi-grid me-2"></i> Dashboard</a></li>
            <li><a class="dropdown-item" href="<?= e(url('profile')) ?>"><i class="bi bi-person-gear me-2"></i> Profile &amp; Settings</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= e(url('logout')) ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
          </ul>
        </div>
      </header>
      <main class="content-area">
        <?php render_flash(); ?>
<?php else: ?>
  <div class="guest-shell">
    <header class="guest-topbar">
      <a class="brand" href="<?= e(url('landing')) ?>">
        <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
        <span class="brand-text">
          <span class="brand-name">IUB Portal</span>
          <small>Islamia University Bahawalpur</small>
        </span>
      </a>
      <nav class="guest-nav">
        <a class="guest-link<?= $page === 'landing' || $page === '' ? ' active' : '' ?>" href="<?= e(url('landing')) ?>">Home</a>
        <a class="btn btn-outline-primary btn-sm px-3" href="<?= e(url('login')) ?>"><i class="bi bi-box-arrow-in-right me-1"></i> Login</a>
        <a class="btn btn-primary btn-sm px-3" href="<?= e(url('register')) ?>"><i class="bi bi-person-plus me-1"></i> Sign Up</a>
      </nav>
    </header>
    <main class="guest-main">
      <?php render_flash(); ?>
<?php endif; ?>
    <?php
}

function render_footer(): void
{
    $user = current_user();
    ?>
<?php if ($user): ?>
      </main>
      <footer class="app-footer">
        <span><strong>IUB &amp; E Web Portal</strong> &copy; <?= e(date('Y')) ?> &middot; The Islamia University of Bahawalpur</span>
        <span class="app-footer-links">
          <a href="https://my.iub.edu.pk" target="_blank" rel="noopener">MyIUB Portal</a>
          <span>Faculty of Computing &middot; IT Department</span>
        </span>
      </footer>
    </div>
  </div>
<?php else: ?>
    </main>
    <footer class="app-footer guest-footer">
      <span><strong>IUB &amp; E Web Portal</strong> &copy; <?= e(date('Y')) ?> &middot; The Islamia University of Bahawalpur</span>
      <span class="app-footer-links">
        <a href="https://my.iub.edu.pk" target="_blank" rel="noopener">MyIUB Portal</a>
        <span>Faculty of Computing &middot; IT Department</span>
      </span>
    </footer>
  </div>
<?php endif; ?>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="public/assets/js/main.js"></script>
</body>
</html>
    <?php
}
