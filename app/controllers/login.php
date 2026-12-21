<?php
// Login by email (registration number also accepted) + password.
// Pending / inactive accounts are blocked with a message.
if (current_user()) {
    $role = current_user()['role'] ?? '';
    if ($role === 'teacher') redirect('teacher_dashboard');
    elseif ($role === 'admin') redirect('admin_dashboard');
    else redirect('student_dashboard');
    exit;
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $identifier = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $user = one(
            "SELECT * FROM users WHERE LOWER(email) = LOWER(?) OR LOWER(registration_number) = LOWER(?) LIMIT 1",
            [$identifier, $identifier]
        );
        if (!$user) {
            $error = 'No registered account found with these credentials.';
        } elseif (empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid password. Please check your credentials and try again.';
        } elseif (($user['status'] ?? '') === 'pending') {
            $error = 'Your account is pending administrator approval. Please wait for activation.';
        } elseif (($user['status'] ?? '') !== 'active') {
            $error = 'Your account is currently deactivated. Please contact the administrator.';
        } else {
            $studentId = null;
            $teacherId = null;
            if ($user['role'] === 'student') {
                $row = one("SELECT id FROM students WHERE user_id = ?", [$user['id']]);
                $studentId = $row['id'] ?? null;
            } elseif ($user['role'] === 'teacher') {
                $row = one("SELECT id FROM teachers WHERE user_id = ?", [$user['id']]);
                $teacherId = $row['id'] ?? null;
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'status' => $user['status'],
                'registration_number' => $user['registration_number'],
                'department_id' => $user['department_id'] !== null ? (int) $user['department_id'] : null,
                'student_id' => $studentId !== null ? (int) $studentId : null,
                'teacher_id' => $teacherId !== null ? (int) $teacherId : null,
            ];
            log_activity('USER_LOGIN', 'User logged in successfully');
            flash('Welcome back, ' . $user['full_name'] . '!', 'success');
            if ($user['role'] === 'teacher') redirect('teacher_dashboard');
            elseif ($user['role'] === 'admin') redirect('admin_dashboard');
            else redirect('student_dashboard');
            exit;
        }
    }
}
render_header('Sign In');
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0 fw-bold">IUB &amp; E Web Portal</h3>
                <small>Sign in to your academic account</small>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= e(url('login')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email / Registration No.</label>
                        <input class="form-control" type="text" id="email" name="email" required
                               placeholder="Email or Registration / Employee ID" value="<?= e($identifier) ?>">
                        <div class="form-text">Enter your institutional email or Roll No. / Employee ID</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" id="password" name="password" required placeholder="Enter your password">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Sign In</button>
                </form>
                <hr>
                <p class="mb-1 text-center">New here? <a href="<?= e(url('register')) ?>">Register Now</a></p>
                <p class="mb-0 text-center"><a href="<?= e(url('password_reset')) ?>">Forgot your password?</a></p>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
