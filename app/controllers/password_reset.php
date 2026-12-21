<?php
// Simulated password recovery: accepts the registered email (and optional
// registration number) and shows a confirmation message. No email is sent
// and the password is not changed by this page.
$error = '';
$email = '';
$regNo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $regNo = trim($_POST['reg_no'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid registered email address.';
    } else {
        // Generic message either way, so account existence is not revealed.
        flash('If an account matches the details provided, password reset instructions have been sent to your registered email. (Simulated — please contact the administrator if you still cannot sign in.)', 'success');
        redirect('login');
        exit;
    }
}
render_header('Password Recovery');
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h3 class="mb-0 fw-bold">Password Recovery</h3>
                <small>Reset your university portal password</small>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= e(url('password_reset')) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Registered Email Address</label>
                        <input class="form-control" type="email" id="email" name="email" required
                               placeholder="name@iub.edu.pk" value="<?= e($email) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="reg_no">Registration / Employee ID</label>
                        <input class="form-control" type="text" id="reg_no" name="reg_no"
                               placeholder="e.g. S23BINFT1M01101" value="<?= e($regNo) ?>">
                        <div class="form-text">Used to verify account ownership</div>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Send Reset Instructions</button>
                </form>
                <hr>
                <p class="mb-0 text-center">Remembered it? <a href="<?= e(url('login')) ?>">Sign In Here</a></p>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
