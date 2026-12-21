<?php
/**
 * Shared helpers for the IUB & E Web Portal (plain PHP, no framework).
 *
 * Session user shape ($_SESSION['user']), set at login:
 *   id, full_name, email, role (student|teacher|admin), status,
 *   registration_number, department_id, student_id (null unless student),
 *   teacher_id (null unless teacher)
 */

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape a value for safe output in HTML. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Build an internal URL: url('student_courses') => index.php?page=student_courses */
function url(string $page, array $params = []): string
{
    $query = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($query);
}

/** Redirect to an internal page (index.php?page=...) and stop execution. */
function redirect(string $page, array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

/**
 * Queue a flash message for display by the layout on the next render.
 * $type is a Bootstrap alert type: success, danger (or error), warning, info.
 * Called with no message, returns and clears the queued messages.
 */
function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message === null) {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }
    // Tolerate the reversed flash('success', 'Message') call style too.
    $types = ['success', 'danger', 'error', 'warning', 'info'];
    if (in_array($message, $types, true) && !in_array($type, $types, true)) {
        [$message, $type] = [$type, $message];
    }
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
    return null;
}

/** The logged-in user array from the session, or null for a guest. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Dashboard page name for a role (used for post-login / access redirects). */
function iub_dashboard_page(?string $role): string
{
    switch ($role) {
        case 'admin':
            return 'admin_dashboard';
        case 'teacher':
            return 'teacher_dashboard';
        case 'student':
            return 'student_dashboard';
        default:
            return 'login';
    }
}

/** Require a logged-in user; guests are sent to the login page. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Please log in to continue.', 'warning');
        redirect('login');
    }
    return $user;
}

/**
 * Require the logged-in user to have one of the given roles,
 * e.g. require_role('admin') or require_role('teacher', 'admin').
 * Users with the wrong role are sent back to their own dashboard.
 */
function require_role(...$roles): array
{
    // Also accept a single array argument: require_role(['teacher', 'admin']).
    if (count($roles) === 1 && is_array($roles[0])) {
        $roles = $roles[0];
    }
    $user = require_login();
    if (!in_array($user['role'] ?? '', $roles, true)) {
        flash('You do not have permission to access that page.', 'danger');
        redirect(iub_dashboard_page($user['role'] ?? null));
    }
    return $user;
}

/** Get (creating if needed) the CSRF token for this session. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden form field carrying the CSRF token: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the CSRF token submitted with a POST form (field name csrf_token).
 * Aborts with HTTP 403 on mismatch. Pass a token explicitly to check a
 * value from somewhere other than $_POST.
 */
function csrf_check(?string $token = null): void
{
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Invalid or expired form token. Please go back and try again.');
    }
}

/**
 * Write an entry to the activity_logs audit table for the current user
 * (or a system entry when nobody is logged in). Never breaks the request:
 * logging failures are swallowed.
 */
function log_activity(string $action, string $details = ''): void
{
    try {
        $user = current_user();
        $ip = null;
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        db_exec(
            'INSERT INTO activity_logs (user_id, action, ip_address, details) VALUES (?, ?, ?, ?)',
            [$user['id'] ?? null, $action, $ip, $details]
        );
    } catch (Throwable $ex) {
        // Audit logging must never take the page down with it.
    }
}

/**
 * Grade + grade point for a total out of 100 (grading scale):
 * A >= 80 (4.00), B >= 70 (3.00), C >= 60 (2.00), D >= 50 (1.00), else F (0.00).
 * Returns ['grade' => 'A', 'grade_point' => 4.0].
 */
function grade_for_total(float $total): array
{
    if ($total >= 80) {
        return ['grade' => 'A', 'grade_point' => 4.00];
    }
    if ($total >= 70) {
        return ['grade' => 'B', 'grade_point' => 3.00];
    }
    if ($total >= 60) {
        return ['grade' => 'C', 'grade_point' => 2.00];
    }
    if ($total >= 50) {
        return ['grade' => 'D', 'grade_point' => 1.00];
    }
    return ['grade' => 'F', 'grade_point' => 0.00];
}

/**
 * Calculate total marks, letter grade and grade point from the three
 * components (midterm max 30, final max 50, assignment max 20), mirroring
 * the grade calculation behaviour: null components are skipped,
 * and if all three are null the result is all nulls.
 * Returns ['total' => float|null, 'grade' => string|null, 'grade_point' => float|null].
 */
function calculate_grade($midTerm, $finalTerm, $assignment): array
{
    $parts = [$midTerm, $finalTerm, $assignment];
    $present = array_filter($parts, function ($p) {
        return $p !== null && $p !== '';
    });

    if (count($present) === 0) {
        return ['total' => null, 'grade' => null, 'grade_point' => null];
    }

    $total = round(array_sum(array_map('floatval', $present)), 2);
    $g = grade_for_total($total);

    return [
        'total'       => $total,
        'grade'       => $g['grade'],
        'grade_point' => $g['grade_point'],
    ];
}

/**
 * Recalculate a student's CGPA, weighted by course credit hours over all
 * marks rows that have a grade point, persist it on students.cgpa and
 * return it (0.00 when the student has no graded courses yet).
 */
function update_cgpa(int $studentId): float
{
    $rows = all(
        'SELECT m.grade_point, c.credit_hours
           FROM marks m
           JOIN courses c ON c.id = m.course_id
          WHERE m.student_id = ? AND m.grade_point IS NOT NULL',
        [$studentId]
    );

    $weightedPoints = 0.0;
    $creditHours = 0;
    foreach ($rows as $row) {
        $ch = (int)$row['credit_hours'];
        if ($ch > 0) {
            $weightedPoints += (float)$row['grade_point'] * $ch;
            $creditHours += $ch;
        }
    }

    $cgpa = $creditHours > 0 ? round($weightedPoints / $creditHours, 2) : 0.00;

    db_exec('UPDATE students SET cgpa = ? WHERE id = ?', [$cgpa, $studentId]);

    return (float)$cgpa;
}

/**
 * Attendance percentage (present / total sessions x 100) for a student in
 * a course, rounded to 2 decimals. Returns 0.0 if no sessions recorded.
 */
function attendance_pct(int $studentId, int $courseId): float
{
    $row = one(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present
           FROM attendance
          WHERE student_id = ? AND course_id = ?",
        [$studentId, $courseId]
    );

    $total = (int)($row['total'] ?? 0);
    if ($total === 0) {
        return 0.0;
    }

    return round(((int)$row['present'] / $total) * 100, 2);
}
