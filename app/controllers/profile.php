<?php
// Personal profile: view + update name/phone/photo (plus address for students,
// qualification/specialization/office for teachers) and change password.
require_login();
$me = current_user();
$userId = (int) $me['id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $row = one("SELECT password_hash FROM users WHERE id = ?", [$userId]);
        if (!$row || empty($row['password_hash']) || !password_verify($current, $row['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        } elseif (!preg_match('/\d/', $new)) {
            $errors[] = 'New password must contain at least one numeric digit.';
        } elseif (!preg_match('/[!@#$%^&*()_+\-=\[\]{}|;:,.<>?]/', $new)) {
            $errors[] = 'New password must contain at least one special character (!@#$%^&* etc.).';
        } elseif ($new !== $confirm) {
            $errors[] = 'New password and confirmation do not match.';
        } else {
            q("UPDATE users SET password_hash = ? WHERE id = ?",
              [password_hash($new, PASSWORD_DEFAULT), $userId]);
            log_activity('PASSWORD_CHANGED', 'User changed their password from profile');
            flash('Password changed successfully!', 'success');
            redirect('profile');
            exit;
        }
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($fullName === '') $errors[] = 'Full name is required.';
        if (!preg_match('/^\d{11}$/', $phone)) {
            $errors[] = 'Phone number must be exactly 11 digits.';
        }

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
                $filename = 'photo_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                    $photoPath = 'public/uploads/' . $filename;
                } else {
                    $errors[] = 'Could not upload the profile photo. Please try again.';
                }
            }
        }

        if (!$errors) {
            if ($photoPath !== null) {
                q("UPDATE users SET full_name = ?, phone = ?, photo = ? WHERE id = ?",
                  [$fullName, $phone, $photoPath, $userId]);
            } else {
                q("UPDATE users SET full_name = ?, phone = ? WHERE id = ?",
                  [$fullName, $phone, $userId]);
            }
            if (($me['role'] ?? '') === 'student') {
                q("UPDATE students SET address = ? WHERE user_id = ?",
                  [trim($_POST['address'] ?? ''), $userId]);
            } elseif (($me['role'] ?? '') === 'teacher') {
                q("UPDATE teachers SET qualification = ?, specialization = ?, office_location = ? WHERE user_id = ?",
                  [trim($_POST['qualification'] ?? ''), trim($_POST['specialization'] ?? ''),
                   trim($_POST['office_location'] ?? ''), $userId]);
            }
            if (isset($_SESSION['user'])) $_SESSION['user']['full_name'] = $fullName;
            log_activity('PROFILE_UPDATED', 'User updated profile information');
            flash('Profile updated successfully!', 'success');
            redirect('profile');
            exit;
        }
    }
}

$user = one("SELECT u.*, d.name AS department_name, d.code AS department_code
             FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE u.id = ?", [$userId]);
$student = null;
$teacher = null;
if (($user['role'] ?? '') === 'student') {
    $student = one("SELECT s.*, p.name AS programme_name, p.code AS programme_code
                    FROM students s LEFT JOIN programmes p ON p.id = s.programme_id WHERE s.user_id = ?", [$userId]);
} elseif (($user['role'] ?? '') === 'teacher') {
    $teacher = one("SELECT * FROM teachers WHERE user_id = ?", [$userId]);
}
render_header('Personal Profile');
?>
<h2 class="fw-bold mb-1">Personal Profile</h2>
<p class="text-muted mb-4">View and update your contact information, photo and password.</p>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card text-center"><div class="card-body">
            <?php if (!empty($user['photo'])): ?>
                <img src="<?= e($user['photo']) ?>" alt="Profile photo" class="rounded-circle mb-3" style="width:140px;height:140px;object-fit:cover">
            <?php else: ?>
                <div class="rounded-circle bg-secondary text-white d-inline-flex align-items-center justify-content-center mb-3" style="width:140px;height:140px;font-size:3rem"><?= e(strtoupper(substr($user['full_name'] ?? '?', 0, 1))) ?></div>
            <?php endif; ?>
            <h4 class="fw-bold mb-1"><?= e($user['full_name']) ?></h4>
            <p class="text-muted mb-2"><?= e(ucfirst($user['role'])) ?> &middot; <?= e($user['registration_number']) ?></p>
            <span class="badge bg-<?= ($user['status'] ?? '') === 'active' ? 'success' : 'warning text-dark' ?>"><?= e(ucfirst($user['status'] ?? '')) ?></span>
            <hr>
            <dl class="row text-start mb-0">
                <dt class="col-sm-5">Email</dt><dd class="col-sm-7"><?= e($user['email']) ?></dd>
                <dt class="col-sm-5">Department</dt><dd class="col-sm-7"><?= e($user['department_name'] ?? '—') ?></dd>
                <?php if ($student): ?>
                    <dt class="col-sm-5">Programme</dt><dd class="col-sm-7"><?= e($student['programme_name'] ?? '—') ?></dd>
                    <dt class="col-sm-5">Semester</dt><dd class="col-sm-7"><?= e($student['current_semester']) ?></dd>
                    <dt class="col-sm-5">CGPA</dt><dd class="col-sm-7"><?= e(number_format((float) ($student['cgpa'] ?? 0), 2)) ?></dd>
                <?php endif; ?>
                <?php if (!empty($user['created_at'])): ?>
                    <dt class="col-sm-5">Member Since</dt><dd class="col-sm-7"><?= e(date('d M Y', strtotime($user['created_at']))) ?></dd>
                <?php endif; ?>
            </dl>
        </div></div>
    </div>

    <div class="col-md-8">
        <div class="card mb-4"><div class="card-body">
            <h5 class="fw-bold mb-3">Update Profile</h5>
            <form method="post" enctype="multipart/form-data" action="<?= e(url('profile')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="full_name">Full Name</label>
                        <input class="form-control" id="full_name" name="full_name" required value="<?= e($user['full_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Phone Number (11 digits)</label>
                        <input class="form-control" id="phone" name="phone" required maxlength="11" value="<?= e($user['phone']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email Address (Read-Only)</label>
                        <input class="form-control" value="<?= e($user['email']) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Registration / Employee ID (Read-Only)</label>
                        <input class="form-control" value="<?= e($user['registration_number']) ?>" readonly>
                    </div>
                    <?php if ($student): ?>
                        <div class="col-12">
                            <label class="form-label" for="address">Home Address</label>
                            <input class="form-control" id="address" name="address" maxlength="255" value="<?= e($student['address'] ?? '') ?>">
                        </div>
                    <?php endif; ?>
                    <?php if ($teacher): ?>
                        <div class="col-md-4">
                            <label class="form-label" for="qualification">Qualification</label>
                            <input class="form-control" id="qualification" name="qualification" maxlength="100" value="<?= e($teacher['qualification'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="specialization">Specialization</label>
                            <input class="form-control" id="specialization" name="specialization" maxlength="100" value="<?= e($teacher['specialization'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="office_location">Office Location</label>
                            <input class="form-control" id="office_location" name="office_location" maxlength="100" value="<?= e($teacher['office_location'] ?? '') ?>">
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="photo">Change Profile Picture</label>
                        <input class="form-control" type="file" id="photo" name="photo" accept="image/*">
                    </div>
                </div>
                <button class="btn btn-primary mt-3" type="submit">Save Changes</button>
            </form>
        </div></div>

        <div class="card"><div class="card-body">
            <h5 class="fw-bold mb-3">Change Password</h5>
            <form method="post" action="<?= e(url('profile')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="current_password">Current Password</label>
                        <input class="form-control" type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="new_password">New Password</label>
                        <input class="form-control" type="password" id="new_password" name="new_password" required placeholder="Minimum 8 characters">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="confirm_password">Confirm New Password</label>
                        <input class="form-control" type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                <div class="form-text">At least 8 characters, one digit and one special character.</div>
                <button class="btn btn-warning mt-3" type="submit">Change Password</button>
            </form>
        </div></div>
    </div>
</div>
<?php render_footer(); ?>
