<?php
require_role('admin');

$departments = all('SELECT id, name, code FROM departments ORDER BY name');

$old = ['full_name' => '', 'registration_number' => '', 'email' => '', 'phone' => '',
        'department' => '', 'qualification' => '', 'specialization' => '', 'office_location' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $password = $_POST['password'] ?? '';
    if ($password === '') {
        $password = 'IUB@12345';
    }
    $deptId = (int)$old['department'];

    if ($old['full_name'] === '' || $old['email'] === '' || $old['phone'] === ''
        || $old['registration_number'] === '' || !$deptId) {
        $errors[] = 'Please fill in all required fields.';
    }
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,11}$/', $old['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (!$errors) {
        if (one('SELECT id FROM users WHERE LOWER(email) = LOWER(?)', [$old['email']])) {
            $errors[] = 'A user with this email address already exists.';
        } elseif (one('SELECT id FROM users WHERE LOWER(registration_number) = LOWER(?)', [$old['registration_number']])) {
            $errors[] = 'A user with this Employee ID already exists.';
        } elseif (!one('SELECT id FROM departments WHERE id = ?', [$deptId])) {
            $errors[] = 'Selected department does not exist.';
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
                 'teacher', $deptId, 'active', $old['registration_number']] // admin-created = active immediately
            );
            $userId = (int)$pdo->lastInsertId();
            q(
                'INSERT INTO teachers (user_id, qualification, specialization, office_location) VALUES (?, ?, ?, ?)',
                [$userId, $old['qualification'], $old['specialization'], $old['office_location']]
            );
            $pdo->commit();
            log_activity('ADMIN_ADD_TEACHER', "Admin created teacher {$old['full_name']} ({$old['registration_number']})");
            flash("Teacher {$old['full_name']} created successfully!", 'success');
            redirect('admin_users', ['role' => 'teacher']);
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Error creating teacher: ' . $ex->getMessage();
        }
    }
}

render_header('Add Teacher');
?>
<div class="container py-4">
  <h2 class="fw-bold mb-3">Add Teacher</h2>
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
  <?php endforeach; ?>
  <?php if (!$departments): ?>
    <div class="alert alert-warning">Create at least one
      <a href="<?= e(url('admin_departments')) ?>">department</a> before adding teachers.</div>
  <?php endif; ?>

  <form method="post" class="card card-body shadow-sm">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Full Name *</label>
        <input type="text" name="full_name" class="form-control" placeholder="Dr. / Prof. / Lecturer name" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Employee ID *</label>
        <input type="text" name="registration_number" class="form-control" placeholder="e.g. IUB-EMP-104" value="<?= e($old['registration_number']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email *</label>
        <input type="email" name="email" class="form-control" placeholder="faculty@iub.edu.pk" value="<?= e($old['email']) ?>" required>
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
        <label class="form-label">Qualification</label>
        <input type="text" name="qualification" class="form-control" placeholder="e.g. Ph.D. in Computer Science" value="<?= e($old['qualification']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Specialization</label>
        <input type="text" name="specialization" class="form-control" placeholder="e.g. Machine Learning, Cloud Systems" value="<?= e($old['specialization']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Office Location</label>
        <input type="text" name="office_location" class="form-control" placeholder="e.g. Faculty Block B, Office 203" value="<?= e($old['office_location']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Password</label>
        <input type="text" name="password" class="form-control" value="IUB@12345">
        <small class="text-muted">Teacher should change this after first login.</small>
      </div>
    </div>
    <div class="mt-4 d-flex gap-2">
      <button class="btn btn-primary" type="submit">Create Teacher</button>
      <a class="btn btn-outline-secondary" href="<?= e(url('admin_users')) ?>">Cancel</a>
    </div>
  </form>
</div>
<?php render_footer(); ?>
