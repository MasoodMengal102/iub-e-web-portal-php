<?php
// Teacher course management: roster, update description, upload a resource
// (file to uploads/ or external URL) and delete own resources.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courseId = (int) ($_GET['id'] ?? $_POST['course_id'] ?? 0);
$course = one("SELECT c.*, d.name AS department_name FROM courses c
               LEFT JOIN departments d ON d.id = c.department_id
               WHERE c.id = ? AND c.teacher_id = ?", [$courseId, $teacherId]);
if (!$course) {
    flash('Course not found or you are not the designated instructor for this course.', 'danger');
    redirect('teacher_courses');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_description') {
        q("UPDATE courses SET description = ? WHERE id = ? AND teacher_id = ?",
          [trim($_POST['description'] ?? ''), $courseId, $teacherId]);
        log_activity('COURSE_DESCRIPTION_UPDATED', 'Updated description for ' . $course['course_code']);
        flash('Course description updated successfully!', 'success');
    } elseif ($action === 'upload_resource') {
        $title = trim($_POST['title'] ?? '');
        $externalUrl = trim($_POST['external_url'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $hasFile = !empty($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($title === '') {
            flash('Resource title is required.', 'danger');
        } elseif (!$hasFile && $externalUrl === '') {
            flash('Please provide either an attachment file or an external link URL.', 'danger');
        } elseif ($externalUrl !== '' && !filter_var($externalUrl, FILTER_VALIDATE_URL)) {
            flash('External URL is not a valid URL.', 'danger');
        } else {
            $filePath = null;
            $uploadError = '';
            if ($hasFile) {
                $file = $_FILES['file'];
                $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
                $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'jpg', 'jpeg', 'png'];
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $uploadError = 'File upload failed. Please try again.';
                } elseif (!in_array($ext, $allowed, true)) {
                    $uploadError = 'File type not allowed. Allowed: ' . implode(', ', $allowed) . '.';
                } elseif (($file['size'] ?? 0) > 20 * 1024 * 1024) {
                    $uploadError = 'File is too large (maximum 20 MB).';
                } else {
                    $uploadDir = __DIR__ . '/../../public/uploads';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                    $filename = 'resource_' . $courseId . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
                        $filePath = 'public/uploads/' . $filename;
                    } else {
                        $uploadError = 'Could not save the uploaded file. Please try again.';
                    }
                }
            }
            if ($uploadError !== '') {
                flash('danger', $uploadError);
            } else {
                q("INSERT INTO course_resources (course_id, uploaded_by, title, file, external_url, description)
                   VALUES (?, ?, ?, ?, ?, ?)",
                  [$courseId, $teacherId, $title, $filePath,
                   $externalUrl !== '' ? $externalUrl : null, $description]);
                log_activity('COURSE_RESOURCE_UPLOADED', "Uploaded resource '" . $title . "' to " . $course['course_code']);
                flash('success', "Resource '" . $title . "' uploaded successfully!");
            }
        }
    } elseif ($action === 'delete_resource') {
        $resourceId = (int) ($_POST['resource_id'] ?? 0);
        $resource = one("SELECT r.* FROM course_resources r
                         JOIN courses c ON c.id = r.course_id
                         WHERE r.id = ? AND r.course_id = ? AND c.teacher_id = ?",
                        [$resourceId, $courseId, $teacherId]);
        if (!$resource) {
            flash('Resource not found.', 'danger');
        } else {
            q("DELETE FROM course_resources WHERE id = ?", [$resourceId]);
            if (!empty($resource['file']) && strpos($resource['file'], 'public/uploads/') === 0) {
                $path = __DIR__ . '/../../' . $resource['file'];
                if (is_file($path)) unlink($path);
            }
            log_activity('COURSE_RESOURCE_DELETED', "Deleted resource '" . $resource['title'] . "'");
            flash('success', "Resource '" . $resource['title'] . "' deleted.");
        }
    }
    redirect('teacher_course_manage', ['id' => $courseId]);
    exit;
}

$resources = all("SELECT * FROM course_resources WHERE course_id = ? ORDER BY uploaded_at DESC", [$courseId]);
$roster = all("SELECT u.full_name, u.registration_number, u.email, u.phone
               FROM enrollments e
               JOIN students s ON s.id = e.student_id
               JOIN users u ON u.id = s.user_id
               WHERE e.course_id = ? AND e.status = 'active'
               ORDER BY u.registration_number", [$courseId]);
render_header('Manage ' . $course['course_code']);
?>
<div class="d-flex justify-content-between align-items-start mb-4">
    <div>
        <h2 class="fw-bold mb-1"><?= e($course['course_code']) ?> — <?= e($course['course_title']) ?></h2>
        <p class="text-muted mb-0"><?= e($course['department_name'] ?? '') ?> &middot; Semester <?= e($course['semester']) ?> &middot; <?= e($course['credit_hours']) ?> Credit Hours &middot; <?= e(count($roster)) ?> Enrolled Students</p>
    </div>
    <div class="btn-group">
        <a class="btn btn-outline-primary" href="<?= e(url('teacher_mark_attendance', ['id' => $courseId])) ?>">Attendance</a>
        <a class="btn btn-outline-primary" href="<?= e(url('teacher_enter_marks', ['id' => $courseId])) ?>">Marks</a>
        <a class="btn btn-outline-secondary" href="<?= e(url('course_detail', ['id' => $courseId])) ?>">Student View</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4"><div class="card-body">
            <h5 class="fw-bold mb-3">Course Description / Overview</h5>
            <form method="post" action="<?= e(url('teacher_course_manage', ['id' => $courseId])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_description">
                <textarea class="form-control mb-3" name="description" rows="4" placeholder="Provide syllabus overview, objectives, and prerequisites..."><?= e($course['description'] ?? '') ?></textarea>
                <button class="btn btn-primary" type="submit">Update Description</button>
            </form>
        </div></div>

        <div class="card mb-4"><div class="card-body">
            <h5 class="fw-bold mb-3">Upload Resource</h5>
            <form method="post" enctype="multipart/form-data" action="<?= e(url('teacher_course_manage', ['id' => $courseId])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload_resource">
                <div class="mb-3">
                    <label class="form-label" for="title">Resource Title *</label>
                    <input class="form-control" id="title" name="title" required maxlength="150" placeholder="e.g. Lecture 1 Slides, Course Outline, Lab 03 Manual">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="file">Attach Document / File</label>
                    <input class="form-control" type="file" id="file" name="file">
                    <div class="form-text">PDF, Word, PowerPoint, Excel, text, zip or image — maximum 20 MB.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="external_url">Or External Reference URL</label>
                    <input class="form-control" type="url" id="external_url" name="external_url" maxlength="300" placeholder="https://example.com/reference-notes">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="res_description">Description</label>
                    <textarea class="form-control" id="res_description" name="description" rows="2"></textarea>
                </div>
                <button class="btn btn-success" type="submit">Upload Resource</button>
            </form>
        </div></div>

        <h4 class="fw-bold mb-3">Uploaded Resources</h4>
        <?php if ($resources): ?>
            <div class="list-group">
                <?php foreach ($resources as $res): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <strong><?= e($res['title']) ?></strong>
                            <span class="badge bg-<?= !empty($res['file']) ? 'primary' : 'info text-dark' ?>"><?= !empty($res['file']) ? 'Downloadable File' : 'Web Link' ?></span>
                            <?php if (!empty($res['description'])): ?><br><small class="text-muted"><?= e($res['description']) ?></small><?php endif; ?>
                            <br><small class="text-muted">Uploaded <?= e(date('d M Y', strtotime($res['uploaded_at']))) ?></small>
                        </div>
                        <div class="btn-group">
                            <?php if (!empty($res['file'])): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e($res['file']) ?>" download>Download</a>
                            <?php elseif (!empty($res['external_url'])): ?>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e($res['external_url']) ?>" target="_blank" rel="noopener">Open</a>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('teacher_course_manage', ['id' => $courseId])) ?>"
                                  onsubmit="return confirm('Delete this resource?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_resource">
                                <input type="hidden" name="resource_id" value="<?= e($res['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted">No resources uploaded yet.</p>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <h4 class="fw-bold mb-3">Enrolled Students (<?= e(count($roster)) ?>)</h4>
        <?php if ($roster): ?>
            <div class="table-responsive"><table class="table table-striped align-middle">
                <thead><tr><th>Roll Number</th><th>Student Name</th><th>Contact</th></tr></thead>
                <tbody>
                <?php foreach ($roster as $st): ?>
                    <tr>
                        <td><?= e($st['registration_number']) ?></td>
                        <td><?= e($st['full_name']) ?></td>
                        <td><small><?= e($st['email']) ?><br><?= e($st['phone']) ?></small></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <p class="text-muted">No students enrolled in this course yet.</p>
        <?php endif; ?>
    </div>
</div>
<?php render_footer(); ?>
