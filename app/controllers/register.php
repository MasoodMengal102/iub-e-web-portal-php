<?php
// Self-registration for students/teachers. Account is created with
// status='pending' plus a students/teachers profile row, awaiting admin approval.
if (current_user()) {
    $role = current_user()['role'] ?? '';
    if ($role === 'teacher') redirect('teacher_dashboard');
    elseif ($role === 'admin') redirect('admin_dashboard');
    else redirect('student_dashboard');
    exit;
}

$departments = all("SELECT * FROM departments ORDER BY name");
$programmes = all("SELECT p.*, d.name AS department_name FROM programmes p JOIN departments d ON d.id = p.department_id ORDER BY p.name");
$errors = [];
$old = [
    'full_name' => '', 'email' => '', 'phone' => '', 'role' => 'student',
    'department_id' => '', 'registration_number' => '', 'programme_id' => '',
    'current_semester' => '1', 'address' => '', 'qualification' => '',
    'specialization' => '', 'office_location' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($old) as $key) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($old['full_name'] === '') $errors[] = 'Full name is required.';
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (!preg_match('/^\d{11}$/', $old['phone'])) {
        $errors[] = 'Phone number must be exactly 11 digits (e.g. 03001234567).';
    }
    if (!in_array($old['role'], ['student', 'teacher'], true)) {
        $errors[] = 'Please select a valid role.';
    }
    if ($old['registration_number'] === '') {
        $errors[] = 'Registration / Employee ID is required.';
    }
    $department = null;
    if ($old['department_id'] !== '') {
        $department = one("SELECT id FROM departments WHERE id = ?", [(int) $old['department_id']]);
    }
    if (!$department) $errors[] = 'Please select your department.';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/\d/', $password)) {
        $errors[] = 'Password must contain at least one numeric digit.';
    } elseif (!preg_match('/[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/', $password)) {
        $errors[] = 'Password must contain at least one special character (!@#$%^&* etc.).';
    }
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    $programme = null;
    $semester = 1;
    if ($old['role'] === 'student') {
        if ($old['programme_id'] !== '') {
            $programme = one("SELECT id FROM programmes WHERE id = ?", [(int) $old['programme_id']]);
        }
        if (!$programme) $errors[] = 'Programme is required for students.';
        $semester = (int) $old['current_semester'];
        if ($semester < 1 || $semester > 8) $errors[] = 'Current semester must be between 1 and 8.';
    } elseif ($old['role'] === 'teacher') {
        if ($old['qualification'] === '') $errors[] = 'Qualification is required for teachers.';
    }

    if (!$errors) {
        if (one("SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1", [$old['email']])) {
            $errors[] = 'An account with this email already exists.';
        }
        if (one("SELECT id FROM users WHERE LOWER(registration_number) = LOWER(?) LIMIT 1", [$old['registration_number']])) {
            $errors[] = 'An account with this Registration / Employee ID already exists.';
        }
    }

    // Optional profile photo
    $photoPath = null;
    if (!$errors && !empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['photo'];
        $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK || !in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)
            || @getimagesize($file['tmp_name']) === false) {
            $errors[] = 'Profile photo must be a valid JPG, PNG, GIF or WebP image.';
        } else {
            $uploadDir = __DIR__ . '/../../public/uploads';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
            $filename = 'photo_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                $photoPath = 'public/uploads/' . $filename;
            } else {
                $errors[] = 'Could not upload the profile photo. Please try again.';
            }
        }
    }

    if (!$errors) {
        try {
            db()->beginTransaction();
            q("INSERT INTO users (full_name, email, phone, role, department_id, status, photo, registration_number, password_hash)
               VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?)",
              [$old['full_name'], $old['email'], $old['phone'], $old['role'], (int) $department['id'],
               $photoPath, $old['registration_number'], password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) db()->lastInsertId();

            if ($old['role'] === 'student') {
                q("INSERT INTO students (user_id, programme_id, current_semester, address, cgpa) VALUES (?, ?, ?, ?, 0.00)",
                  [$userId, (int) $programme['id'], $semester, $old['address']]);
            } else {
                q("INSERT INTO teachers (user_id, qualification, specialization, office_location) VALUES (?, ?, ?, ?)",
                  [$userId, $old['qualification'], $old['specialization'], $old['office_location']]);
            }
            db()->commit();
            log_activity('USER_REGISTERED', 'New ' . strtoupper($old['role']) . ' registration: ' . $old['full_name'] . ' (' . $old['registration_number'] . ')');
            flash('Registration submitted successfully! Your account is currently pending Administrator approval. You will be able to log in once activated.', 'success');
            redirect('login');
            exit;
        } catch (Throwable $ex) {
            if (db()->inTransaction()) db()->rollBack();
            $errors[] = 'An error occurred while creating your account. Please try again.';
        }
    }
}
render_header('Create University Account');
?>
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0 fw-bold">Create University Account</h3>
                <small>Registration requires administrator approval before you can sign in.</small>
            </div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul></div>
                <?php endif; ?>
                <form method="post" enctype="multipart/form-data" action="<?= e(url('register')) ?>">
                    <?= csrf_field() ?>
                    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Account &amp; Role Information</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="full_name">Full Name *</label>
                            <input class="form-control" id="full_name" name="full_name" required placeholder="Full Name as per ID card" value="<?= e($old['full_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email Address *</label>
                            <input class="form-control" type="email" id="email" name="email" required placeholder="name@iub.edu.pk" value="<?= e($old['email']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="phone">Contact Phone *</label>
                            <input class="form-control" id="phone" name="phone" required maxlength="11" placeholder="03001234567 (11 digits)" value="<?= e($old['phone']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="registration_number">Registration / Employee ID *</label>
                            <input class="form-control" id="registration_number" name="registration_number" required placeholder="Student Roll No / Teacher Employee ID" value="<?= e($old['registration_number']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="roleSelect">Role *</label>
                            <select class="form-select" id="roleSelect" name="role" required>
                                <option value="student"<?= $old['role'] === 'student' ? ' selected' : '' ?>>Student</option>
                                <option value="teacher"<?= $old['role'] === 'teacher' ? ' selected' : '' ?>>Teacher</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="department_id">Department *</label>
                            <select class="form-select" id="department_id" name="department_id" required>
                                <option value="">Select Department...</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= e($dept['id']) ?>"<?= (string) $old['department_id'] === (string) $dept['id'] ? ' selected' : '' ?>><?= e($dept['name']) ?> (<?= e($dept['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div id="studentFields" class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label" for="programme_id">Programme / Degree *</label>
                            <select class="form-select" id="programme_id" name="programme_id">
                                <option value="">Select Programme...</option>
                                <?php foreach ($programmes as $prog): ?>
                                    <option value="<?= e($prog['id']) ?>"<?= (string) $old['programme_id'] === (string) $prog['id'] ? ' selected' : '' ?>><?= e($prog['name']) ?> (<?= e($prog['code']) ?>) — <?= e($prog['department_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="current_semester">Current Semester</label>
                            <input class="form-control" type="number" min="1" max="8" id="current_semester" name="current_semester" value="<?= e($old['current_semester']) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="address">Residential Address</label>
                            <input class="form-control" id="address" name="address" maxlength="255" placeholder="Residential address" value="<?= e($old['address']) ?>">
                        </div>
                    </div>

                    <div id="teacherFields" class="row g-3 mt-1" style="display:none">
                        <div class="col-md-4">
                            <label class="form-label" for="qualification">Qualification *</label>
                            <input class="form-control" id="qualification" name="qualification" maxlength="100" placeholder="e.g., M.Phil / Ph.D in Computer Science" value="<?= e($old['qualification']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="specialization">Specialization</label>
                            <input class="form-control" id="specialization" name="specialization" maxlength="100" placeholder="e.g., Artificial Intelligence, Networks" value="<?= e($old['specialization']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="office_location">Office Location</label>
                            <input class="form-control" id="office_location" name="office_location" maxlength="100" placeholder="e.g., Academic Block 2, Room 104" value="<?= e($old['office_location']) ?>">
                        </div>
                    </div>

                    <h5 class="fw-bold text-primary border-bottom pb-2 my-3">2. Security &amp; Photo</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password *</label>
                            <input class="form-control" type="password" id="password" name="password" required placeholder="Minimum 8 characters">
                            <div class="form-text">At least 8 characters, one digit and one special character.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="confirm_password">Confirm Password *</label>
                            <input class="form-control" type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="photo">Passport Size Photo</label>
                            <input class="form-control" type="file" id="photo" name="photo" accept="image/*">
                        </div>
                    </div>
                    <button class="btn btn-primary w-100 mt-4" type="submit">Register</button>
                </form>
                <hr>
                <p class="mb-0 text-center">Already registered? <a href="<?= e(url('login')) ?>">Sign In Here</a></p>
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    var role = document.getElementById('roleSelect');
    function toggle() {
        document.getElementById('studentFields').style.display = role.value === 'student' ? '' : 'none';
        document.getElementById('teacherFields').style.display = role.value === 'teacher' ? '' : 'none';
    }
    role.addEventListener('change', toggle);
    toggle();
})();
</script>
<?php render_footer(); ?>
