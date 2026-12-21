<?php
require_role('admin');

$departments = all('SELECT id, name, code FROM departments ORDER BY name');
$programmes  = all('SELECT id, name, code, department_id FROM programmes ORDER BY name');

$old = ['full_name' => '', 'registration_number' => '', 'email' => '', 'phone' => '',
        'department' => '', 'programme' => '', 'semester' => 1, 'address' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $old['semester'] = (int)($_POST['semester'] ?? 1);
    $password = $_POST['password'] ?? '';
    if ($password === '') {
        $password = 'IUB@12345';
    }
    $deptId = (int)$old['department'];
    $progId = (int)$old['programme'];

    if ($old['full_name'] === '' || $old['email'] === '' || $old['phone'] === ''
        || $old['registration_number'] === '' || !$deptId || !$progId) {
        $errors[] = 'Please fill in all required fields.';
    }
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,11}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if ($old['semester'] < 1 || $old['semester'] > 8) {
        $errors[] = 'Semester must be between 1 and 8.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (!$errors) {
        if (one('SELECT id FROM users WHERE LOWER(email) = LOWER(?)', [$old['email']])) {
            $errors[] = 'A user with this email address already exists.';
        } elseif (one('SELECT id FROM users WHERE LOWER(registration_number) = LOWER(?)', [$old['registration_number']])) {
            $errors[] = 'A user with this Registration Number already exists.';
        } elseif (!one('SELECT id FROM departments WHERE id = ?', [$deptId])) {
            $errors[] = 'Selected department does not exist.';
        } elseif (!one('SELECT id FROM programmes WHERE id = ?', [$progId])) {
            $errors[] = 'Selected programme does not exist.';
        }
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            q(
                'INSERT INTO users (password_hash, full_name, email, phone, role, department_id, status, registration_number)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [password_hash($password, PASSWORD_DEFAULT), $old['full_name'], $old['email'], $old['phone'],
                 'student', $deptId, 'active', $old['registration_number']] // admin-created = active immediately
            );
            $userId = (int)$pdo->lastInsertId();
            q(
                'INSERT INTO students (user_id, programme_id, current_semester, address, cgpa) VALUES (?, ?, ?, ?, 0)',
                [$userId, $progId, $old['semester'], $old['address']]
            );
            $pdo->commit();
            log_activity('ADMIN_ADD_STUDENT', "Admin created student {$old['full_name']} ({$old['registration_number']})");
            flash("Student {$old['full_name']} created successfully!", 'success');
            redirect('admin_users', ['role' => 'student']);
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Error creating student: ' . $ex->getMessage();
        }
    }
}

render_header('Add Student');
?>
<div class="container py-4">
  <h2 class="fw-bold mb-3">Add Student</h2>
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
  <?php endforeach; ?>
  <?php if (!$departments || !$programmes): ?>
    <div class="alert alert-warning">Create at least one
      <a href="<?= e(url('admin_departments')) ?>">department</a> and one
      <a href="<?= e(url('admin_programmes')) ?>">programme</a> before adding students.</div>
  <?php endif; ?>

  <form method="post" class="card card-body shadow-sm">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Full Name *</label>
        <input type="text" name="full_name" class="form-control" placeholder="Full name as per university records" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Registration Number *</label>
        <input type="text" name="registration_number" class="form-control" placeholder="e.g. S23BINFT1M01101" value="<?= e($old['registration_number']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" placeholder="student@iub.edu.pk" value="<?= e($old['email']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Phone *</label>
        <input type="text" name="phone" class="form-control" placeholder="03001234567" value="<?= e($old['phone']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Department *</label>
        <select name="department" class="form-select" required>
          <option value="">Select department</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= (string)$old['department'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?> (<?= e($d['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Programme *</label>
        <select name="programme" class="form-select" required>
          <option value="">Select programme</option>
          <?php foreach ($programmes as $pr): ?>
            <option value="<?= (int)$pr['id'] ?>" <?= (string)$old['programme'] === (string)$pr['id'] ? 'selected' : '' ?>><?= e($pr['name']) ?> (<?= e($pr['code']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Current Semester *</label>
        <input type="number" name="semester" min="1" max="8" value="<?= (int)$old['semester'] ?>" class="form-control" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Password</label>
        <input type="text" name="password" class="form-control" value="IUB@12345">
        <small class="text-muted">Student should change this after first login.</small>
      </div>
      <div class="col-12">
        <label class="form-label">Address</label>
        <input type="text" name="address" class="form-control" placeholder="Home/Hostel address" value="<?= e($old['address']) ?>">
      </div>
    </div>
    <div class="mt-4 d-flex gap-2">
      <button class="btn btn-primary" type="submit">Create Student</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('admin_users')) ?>">Cancel</a>
    </div>
  </form>
</div>
<?php render_footer(); ?>
