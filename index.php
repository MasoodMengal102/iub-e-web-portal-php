<?php
/**
 * IUB Portal (PHP) — front controller / router.
 * Usage: index.php?page=<page_name>[&extra=params]
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/app/models/db.php';
require_once __DIR__ . '/app/models/helpers.php';
require_once __DIR__ . '/app/views/layout.php';

// Whitelist: page name => file in pages/
$routes = [
    // Public / auth
    'landing'                => 'landing.php',
    'login'                  => 'login.php',
    'register'               => 'register.php',
    'logout'                 => 'logout.php',
    'profile'                => 'profile.php',
    'password_reset'         => 'password_reset.php',
    // Student
    'student_dashboard'      => 'student_dashboard.php',
    'student_courses'        => 'student_courses.php',
    'course_detail'          => 'course_detail.php',
    'student_attendance'     => 'student_attendance.php',
    'student_results'        => 'student_results.php',
    'student_announcements'  => 'student_announcements.php',
    // Teacher
    'teacher_dashboard'      => 'teacher_dashboard.php',
    'teacher_courses'        => 'teacher_courses.php',
    'teacher_course_manage'  => 'teacher_course_manage.php',
    'teacher_attendance'     => 'teacher_attendance.php',
    'teacher_mark_attendance'=> 'teacher_mark_attendance.php',
    'teacher_view_attendance'=> 'teacher_view_attendance.php',
    'teacher_marks'          => 'teacher_marks.php',
    'teacher_enter_marks'    => 'teacher_enter_marks.php',
    'teacher_announcements'  => 'teacher_announcements.php',
    // Admin
    'admin_dashboard'        => 'admin_dashboard.php',
    'admin_users'            => 'admin_users.php',
    'admin_pending'          => 'admin_pending.php',
    'admin_add_student'      => 'admin_add_student.php',
    'admin_add_teacher'      => 'admin_add_teacher.php',
    'admin_departments'      => 'admin_departments.php',
    'admin_programmes'       => 'admin_programmes.php',
    'admin_courses'          => 'admin_courses.php',
    'admin_enrollments'      => 'admin_enrollments.php',
    'admin_logs'             => 'admin_logs.php',
];

$page = $_GET['page'] ?? 'landing';
if (!is_string($page) || $page === '') {
    $page = 'landing';
}

// Generic dashboard: dispatch by the logged-in user's role.
if ($page === 'dashboard') {
    $user = current_user();
    if (!$user) {
        redirect('login');
        exit;
    }
    $byRole = [
        'admin'   => 'admin_dashboard',
        'teacher' => 'teacher_dashboard',
        'student' => 'student_dashboard',
    ];
    redirect($byRole[$user['role']] ?? 'landing');
    exit;
}

if (!isset($routes[$page])) {
    http_response_code(404);
    render_header('Page Not Found');
    echo '<div class="container py-5 text-center">'
        . '<h1 class="display-4 fw-bold">404</h1>'
        . '<p class="lead">The page you requested does not exist.</p>'
        . '<a class="btn btn-primary" href="' . e(url('landing')) . '">Go to Home</a>'
        . '</div>';
    render_footer();
    exit;
}

$file = __DIR__ . '/app/controllers/' . $routes[$page];
if (!is_file($file)) {
    http_response_code(404);
    render_header('Page Not Found');
    echo '<div class="container py-5 text-center">'
        . '<h1 class="display-4 fw-bold">404</h1>'
        . '<p class="lead">This page is not available yet.</p>'
        . '<a class="btn btn-primary" href="' . e(url('landing')) . '">Go to Home</a>'
        . '</div>';
    render_footer();
    exit;
}

require $file;
