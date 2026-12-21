<?php
// Teacher announcements: create for an own course, list own, delete own.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courses = all("SELECT id, course_code, course_title FROM courses WHERE teacher_id = ? ORDER BY course_code", [$teacherId]);
$selectedCourse = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete') {
        $announcementId = (int) ($_POST['announcement_id'] ?? 0);
        $announcement = one("SELECT * FROM announcements WHERE id = ? AND teacher_id = ?",
                            [$announcementId, $teacherId]);
        if (!$announcement) {
            flash('Announcement not found.', 'danger');
        } else {
            q("DELETE FROM announcements WHERE id = ? AND teacher_id = ?", [$announcementId, $teacherId]);
            log_activity('ANNOUNCEMENT_DELETED', "Deleted announcement '" . $announcement['title'] . "'");
            flash('success', "Announcement '" . $announcement['title'] . "' deleted.");
        }
        redirect('teacher_announcements');
        exit;
    }

    $courseId = (int) ($_POST['course_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (!$courseId || $title === '' || $content === '') {
        flash('Course, title, and announcement content are required.', 'danger');
        redirect('teacher_announcements', $courseId ? ['course_id' => $courseId] : []);
        exit;
    }
    $course = one("SELECT * FROM courses WHERE id = ? AND teacher_id = ?", [$courseId, $teacherId]);
    if (!$course) {
        flash('You can only post announcements for your own assigned courses.', 'danger');
        redirect('teacher_announcements');
        exit;
    }
    q("INSERT INTO announcements (course_id, teacher_id, title, content)
       VALUES (?, ?, ?, ?)",
      [$courseId, $teacherId, $title, $content]);
    log_activity('ANNOUNCEMENT_POSTED', "Posted announcement '" . $title . "' for " . $course['course_code']);
    flash('success', "Announcement '" . $title . "' posted successfully!");
    redirect('teacher_announcements');
    exit;
}

$announcements = all("SELECT a.*, c.course_code, c.course_title
                      FROM announcements a JOIN courses c ON c.id = a.course_id
                      WHERE a.teacher_id = ?
                      ORDER BY a.created_at DESC", [$teacherId]);
render_header('Course Announcements');
?>
<h2 class="fw-bold mb-1">Course Announcements</h2>
<p class="text-muted mb-4">Publish notices and updates directly to enrolled students.</p>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <h5 class="fw-bold mb-3">Post New Announcement</h5>
            <?php if ($courses): ?>
                <form method="post" action="<?= e(url('teacher_announcements')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label class="form-label" for="course_id">Target Course *</label>
                        <select class="form-select" id="course_id" name="course_id" required>
                            <option value="">Select Course...</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= e($c['id']) ?>"<?= $selectedCourse === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['course_code']) ?> — <?= e($c['course_title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="title">Title / Subject *</label>
                        <input class="form-control" id="title" name="title" required maxlength="150" placeholder="e.g. Midterm Examination Schedule, Assignment 2 Deadline">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="content">Message Content *</label>
                        <textarea class="form-control" id="content" name="content" rows="5" required placeholder="Write full announcement details here..."></textarea>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Publish Announcement</button>
                </form>
            <?php else: ?>
                <p class="text-muted mb-0">You have no assigned courses, so you cannot post announcements yet.</p>
            <?php endif; ?>
        </div></div>
    </div>

    <div class="col-lg-7">
        <h4 class="fw-bold mb-3">My Announcements</h4>
        <?php if ($announcements): ?>
            <?php foreach ($announcements as $ann): ?>
                <div class="card mb-3"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5 class="fw-bold text-dark mb-0"><?= e($ann['title']) ?></h5>
                            <p class="text-muted small mb-2">
                                <?= e($ann['course_code']) ?> — <?= e($ann['course_title']) ?>
                                &middot; <?= e(date('d M Y, h:i A', strtotime($ann['created_at']))) ?>
                            </p>
                        </div>
                        <form method="post" action="<?= e(url('teacher_announcements')) ?>"
                              onsubmit="return confirm('Delete this announcement?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="announcement_id" value="<?= e($ann['id']) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </div>
                    <p class="mb-0"><?= nl2br(e($ann['content'])) ?></p>
                </div></div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-4">
                <h4 class="fw-bold text-muted">No Announcements Found</h4>
                <p class="text-muted">Announcements you post will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php render_footer(); ?>
