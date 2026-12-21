<?php
// Enter marks: midterm (max 30), final (max 50), assignment (max 20).
// Total/grade/grade_point are auto-calculated (A>=80:4.00, B>=70:3.00,
// C>=60:2.00, D>=50:1.00, F<50:0.00) and the student's CGPA is refreshed.
// Locked marks cannot be edited. Action "finalize" saves and locks.
require_role('teacher');
$me = current_user();
$teacherId = $me['teacher_id'] ?? null;
if (!$teacherId) {
    $row = one("SELECT id FROM teachers WHERE user_id = ?", [$me['id']]);
    $teacherId = $row['id'] ?? 0;
}
$courseId = (int) ($_GET['id'] ?? $_POST['course_id'] ?? 0);
$course = one("SELECT * FROM courses WHERE id = ? AND teacher_id = ?", [$courseId, $teacherId]);
if (!$course) {
    flash('Course not found or you are not the designated instructor for this course.', 'danger');
    redirect('teacher_marks');
    exit;
}
$roster = all("SELECT s.id AS student_id, u.full_name, u.registration_number
               FROM enrollments e
               JOIN students s ON s.id = e.student_id
               JOIN users u ON u.id = s.user_id
               WHERE e.course_id = ? AND e.status = 'active'
               ORDER BY u.registration_number", [$courseId]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $finalize = (($_POST['action'] ?? 'save') === 'finalize');
    $saved = 0;
    $lockedPrevented = 0;
    $errors = [];
    $touchedStudents = [];

    foreach ($roster as $st) {
        $studentId = (int) $st['student_id'];
        $existing = one("SELECT * FROM marks WHERE student_id = ? AND course_id = ?", [$studentId, $courseId]);
        if ($existing && !empty($existing['is_locked'])) {
            $lockedPrevented++;
            continue;
        }
        $fields = [
            'mid_term' => ['value' => trim($_POST['mid_' . $studentId] ?? ''), 'max' => 30, 'label' => 'Mid-term'],
            'final_term' => ['value' => trim($_POST['final_' . $studentId] ?? ''), 'max' => 50, 'label' => 'Final-term'],
            'assignment' => ['value' => trim($_POST['assign_' . $studentId] ?? ''), 'max' => 20, 'label' => 'Assignment'],
        ];
        $values = [];
        $rowError = '';
        foreach ($fields as $key => $field) {
            if ($field['value'] === '') {
                $values[$key] = null;
            } elseif (!is_numeric($field['value'])) {
                $rowError = $field['label'] . ' marks for ' . $st['full_name'] . ' must be a number.';
                break;
            } else {
                $num = round((float) $field['value'], 2);
                if ($num < 0 || $num > $field['max']) {
                    $rowError = $field['label'] . ' marks for ' . $st['full_name'] . ' must be between 0 and ' . $field['max'] . '.';
                    break;
                }
                $values[$key] = $num;
            }
        }
        if ($rowError !== '') {
            $errors[] = $rowError;
            continue;
        }
        if (!$existing && $values['mid_term'] === null && $values['final_term'] === null && $values['assignment'] === null) {
            continue; // nothing entered for this student yet
        }

        $calc = calculate_grade($values['mid_term'], $values['final_term'], $values['assignment']);
        $total = $calc['total'];
        $grade = $calc['grade'];
        $gradePoint = $calc['grade_point'];
        $isLocked = $finalize ? 1 : (int) ($existing['is_locked'] ?? 0);

        if ($existing) {
            q("UPDATE marks SET mid_term = ?, final_term = ?, assignment = ?, total_marks = ?,
                                grade = ?, grade_point = ?, is_locked = ?, updated_by = ?
               WHERE id = ?",
              [$values['mid_term'], $values['final_term'], $values['assignment'], $total,
               $grade, $gradePoint, $isLocked, $teacherId, $existing['id']]);
        } else {
            q("INSERT INTO marks (student_id, course_id, mid_term, final_term, assignment, total_marks,
                                  grade, grade_point, semester, is_locked, updated_by)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
              [$studentId, $courseId, $values['mid_term'], $values['final_term'], $values['assignment'],
               $total, $grade, $gradePoint, (int) $course['semester'], $isLocked, $teacherId]);
        }
        $saved++;
        $touchedStudents[] = $studentId;
    }

    foreach ($touchedStudents as $sid) {
        update_cgpa($sid);
    }
    log_activity('MARKS_ENTERED', 'Entered/updated marks for ' . $course['course_code']
        . ' (' . $saved . ' students evaluated, finalized=' . ($finalize ? 'true' : 'false') . ')');
    foreach ($errors as $err) {
        flash($err, 'danger');
    }
    if ($lockedPrevented > 0) {
        flash($lockedPrevented . ' locked record(s) were protected from modification.', 'warning');
    }
    if ($saved > 0) {
        flash('Marks for ' . $course['course_code'] . ' saved successfully!'
            . ($finalize ? ' Marks are now finalized and locked.' : ''), 'success');
    } elseif (!$errors) {
        flash('No marks were entered.', 'info');
    }
    redirect('teacher_enter_marks', ['id' => $courseId]);
    exit;
}

$marksByStudent = [];
foreach (all("SELECT * FROM marks WHERE course_id = ?", [$courseId]) as $m) {
    $marksByStudent[(int) $m['student_id']] = $m;
}
$lockedCount = 0;
foreach ($roster as $st) {
    $m = $marksByStudent[(int) $st['student_id']] ?? null;
    if ($m && !empty($m['is_locked'])) $lockedCount++;
}
render_header('Enter Marks — ' . $course['course_code']);
?>
<h2 class="fw-bold mb-1">Enter Marks</h2>
<p class="text-muted mb-2"><?= e($course['course_code']) ?> — <?= e($course['course_title']) ?> &middot; Semester <?= e($course['semester']) ?></p>
<p class="text-muted small mb-4">Evaluation Scheme: Midterm (30) + Final (50) + Assignment (20) = Total (100).
Leave a field blank if not yet conducted. Grading: A = 80–100 (4.00), B = 70–79 (3.00), C = 60–69 (2.00), D = 50–59 (1.00), F = Below 50 (0.00).</p>

<?php if ($lockedCount > 0): ?>
    <div class="alert alert-dark"><?= e($lockedCount) ?> record(s) are finalized / locked. Locked marks cannot be edited — contact the administrator to unlock.</div>
<?php endif; ?>

<?php if ($roster): ?>
    <form method="post" action="<?= e(url('teacher_enter_marks', ['id' => $courseId])) ?>">
        <?= csrf_field() ?>
        <div class="table-responsive"><table class="table table-striped align-middle">
            <thead><tr>
                <th>Roll Number</th><th>Student Name</th>
                <th>Midterm (30)</th><th>Final (50)</th><th>Assignment (20)</th>
                <th>Total (100)</th><th>Grade</th><th>Status</th>
            </tr></thead>
            <tbody>
            <?php foreach ($roster as $st): ?>
                <?php
                    $m = $marksByStudent[(int) $st['student_id']] ?? null;
                    $locked = $m && !empty($m['is_locked']);
                ?>
                <tr>
                    <td><?= e($st['registration_number']) ?></td>
                    <td><?= e($st['full_name']) ?></td>
                    <td><input class="form-control" type="number" step="0.01" min="0" max="30" placeholder="0-30"
                               name="mid_<?= e($st['student_id']) ?>"
                               value="<?= $m && $m['mid_term'] !== null ? e($m['mid_term']) : '' ?>"<?= $locked ? ' disabled' : '' ?>></td>
                    <td><input class="form-control" type="number" step="0.01" min="0" max="50" placeholder="0-50"
                               name="final_<?= e($st['student_id']) ?>"
                               value="<?= $m && $m['final_term'] !== null ? e($m['final_term']) : '' ?>"<?= $locked ? ' disabled' : '' ?>></td>
                    <td><input class="form-control" type="number" step="0.01" min="0" max="20" placeholder="0-20"
                               name="assign_<?= e($st['student_id']) ?>"
                               value="<?= $m && $m['assignment'] !== null ? e($m['assignment']) : '' ?>"<?= $locked ? ' disabled' : '' ?>></td>
                    <td><strong><?= $m && $m['total_marks'] !== null ? e(number_format((float) $m['total_marks'], 2)) : '—' ?></strong></td>
                    <td><?= $m && $m['grade'] ? e($m['grade']) . ' (' . e(number_format((float) $m['grade_point'], 2)) . ')' : '—' ?></td>
                    <td><?php if ($locked): ?><span class="badge bg-dark">Locked</span><?php else: ?><span class="badge bg-success">Editable</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <button class="btn btn-primary" type="submit" name="action" value="save">Save Marks</button>
        <button class="btn btn-dark" type="submit" name="action" value="finalize"
                onclick="return confirm('Finalize and lock these marks? Locked marks cannot be edited without administrator approval.');">Save &amp; Finalize (Lock)</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('teacher_marks')) ?>">Back to Courses</a>
    </form>
<?php else: ?>
    <div class="alert alert-info">No students are enrolled in this course yet, so there are no marks to enter.</div>
<?php endif; ?>
<?php render_footer(); ?>
