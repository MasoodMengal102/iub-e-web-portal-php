<?php
// Public landing page
$user = current_user();
$departments = all("SELECT * FROM departments ORDER BY name LIMIT 6");
$totalCourses = (int) (one("SELECT COUNT(*) AS c FROM courses")['c'] ?? 0);
$totalStudents = (int) (one("SELECT COUNT(*) AS c FROM students s JOIN users u ON u.id = s.user_id WHERE u.status = 'active'")['c'] ?? 0);
$totalTeachers = (int) (one("SELECT COUNT(*) AS c FROM teachers t JOIN users u ON u.id = t.user_id WHERE u.status = 'active'")['c'] ?? 0);

$dashboardPage = null;
if ($user) {
    if (($user['role'] ?? '') === 'student') $dashboardPage = 'student_dashboard';
    elseif (($user['role'] ?? '') === 'teacher') $dashboardPage = 'teacher_dashboard';
    elseif (($user['role'] ?? '') === 'admin') $dashboardPage = 'admin_dashboard';
}
render_header('IUB & E Web Portal');
?>
<div class="p-5 mb-4 bg-primary text-white rounded-3">
    <div class="container-fluid py-3">
        <h1 class="display-5 fw-bold">IUB &amp; E Web Portal</h1>
        <p class="col-md-9 fs-5">The Islamia University of Bahawalpur — one portal for courses, attendance, results and announcements for students, teachers and administrators.</p>
        <?php if ($dashboardPage): ?>
            <a class="btn btn-light btn-lg me-2" href="<?= e(url($dashboardPage)) ?>">Go to My Dashboard</a>
            <a class="btn btn-outline-light btn-lg" href="<?= e(url('logout')) ?>">Logout</a>
        <?php else: ?>
            <a class="btn btn-light btn-lg me-2" href="<?= e(url('login')) ?>">Sign In</a>
            <a class="btn btn-outline-light btn-lg" href="<?= e(url('register')) ?>">Register Now</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4 text-center">
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h2 class="display-6 fw-bold text-primary mb-0"><?= e($totalCourses) ?></h2>
        <p class="text-muted mb-0">Courses Offered</p>
    </div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h2 class="display-6 fw-bold text-success mb-0"><?= e($totalStudents) ?></h2>
        <p class="text-muted mb-0">Registered Students</p>
    </div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h2 class="display-6 fw-bold text-warning mb-0"><?= e($totalTeachers) ?></h2>
        <p class="text-muted mb-0">Faculty Instructors</p>
    </div></div></div>
    <div class="col-md-3"><div class="card h-100"><div class="card-body">
        <h2 class="display-6 fw-bold text-info mb-0">100%</h2>
        <p class="text-muted mb-0">Digitalized Workflow</p>
    </div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-7">
        <h3 class="fw-bold text-primary mb-3">About The Islamia University of Bahawalpur</h3>
        <p>The IUB &amp; E Web Portal digitizes the academic workflow: students track enrolled courses, attendance percentages, marks, grades and CGPA, while teachers manage course material, mark attendance, enter marks and post announcements for their classes.</p>
        <h4 class="fw-bold text-primary mt-4 mb-3">Academic Departments</h4>
        <?php if ($departments): ?>
            <div class="list-group">
                <?php foreach ($departments as $dept): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <span><?= e($dept['name']) ?><?php if (!empty($dept['description'])): ?><br><small class="text-muted"><?= e($dept['description']) ?></small><?php endif; ?></span>
                        <span class="badge bg-primary rounded-pill"><?= e($dept['code']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted">Departments will appear here once added by the administrator.</p>
        <?php endif; ?>
    </div>
    <div class="col-md-5">
        <h3 class="fw-bold mb-3">Key Portal Modules</h3>
        <div class="card mb-3"><div class="card-body">
            <h4 class="card-title fw-bold">Student Portal</h4>
            <p class="card-text text-muted mb-0">Enrolled courses, course resources, attendance records, results &amp; CGPA and course announcements.</p>
        </div></div>
        <div class="card mb-3"><div class="card-body">
            <h4 class="card-title fw-bold">Teacher Portal</h4>
            <p class="card-text text-muted mb-0">Assigned courses, resource uploads, attendance marking, marks entry and announcements.</p>
        </div></div>
        <div class="card"><div class="card-body">
            <h4 class="card-title fw-bold">Admin Panel</h4>
            <p class="card-text text-muted mb-0">Registration approvals, departments, programmes, courses, enrollments and activity logs.</p>
        </div></div>
    </div>
</div>
<?php render_footer(); ?>
