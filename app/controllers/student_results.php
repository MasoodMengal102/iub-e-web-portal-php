<?php
// Student results: semester-wise marks/grades, semester GPA and CGPA
// weighted by credit hours.
require_role('student');
$me = current_user();
$studentId = $me['student_id'] ?? null;
if (!$studentId) {
    $row = one("SELECT id FROM students WHERE user_id = ?", [$me['id']]);
    $studentId = $row['id'] ?? 0;
}
if ($studentId) {
    update_cgpa((int) $studentId);
}
$student = one("SELECT s.*, p.name AS programme_name
                FROM students s LEFT JOIN programmes p ON p.id = s.programme_id
                WHERE s.id = ?", [$studentId]);
$marks = all("SELECT m.*, c.course_code, c.course_title, c.credit_hours
              FROM marks m JOIN courses c ON c.id = m.course_id
              WHERE m.student_id = ?
              ORDER BY m.semester, c.course_code", [$studentId]);

$semesters = [];
$totalWeighted = 0.0;
$totalCredits = 0;
foreach ($marks as $m) {
    $sem = (int) $m['semester'];
    if (!isset($semesters[$sem])) {
        $semesters[$sem] = ['records' => [], 'weighted' => 0.0, 'credits' => 0];
    }
    $semesters[$sem]['records'][] = $m;
    if ($m['grade_point'] !== null && (int) $m['credit_hours'] > 0) {
        $semesters[$sem]['weighted'] += (float) $m['grade_point'] * (int) $m['credit_hours'];
        $semesters[$sem]['credits'] += (int) $m['credit_hours'];
        $totalWeighted += (float) $m['grade_point'] * (int) $m['credit_hours'];
        $totalCredits += (int) $m['credit_hours'];
    }
}
$cgpa = $student ? (float) ($student['cgpa'] ?? 0) : ($totalCredits > 0 ? round($totalWeighted / $totalCredits, 2) : 0.0);
render_header('Academic Results & Transcripts');
?>
<h2 class="fw-bold mb-1">Academic Results &amp; Transcripts</h2>
<p class="text-muted mb-4">
    <?= e($me['full_name']) ?> (<?= e($me['registration_number']) ?>)
    <?php if (!empty($student['programme_name'])): ?> &middot; <?= e($student['programme_name']) ?><?php endif; ?>
</p>

<div class="row g-3 mb-4 text-center">
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-success"><?= e(number_format($cgpa, 2)) ?></h3>
        <p class="text-muted mb-0">Cumulative GPA (CGPA) — Out of 4.00<br><small>Weighted by course credit hours</small></p>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-primary"><?= e(count($marks)) ?></h3>
        <p class="text-muted mb-0">Graded Courses</p>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <h3 class="fw-bold mb-0 text-secondary"><?= e($totalCredits) ?></h3>
        <p class="text-muted mb-0">Credit Hours Completed</p>
    </div></div></div>
</div>

<p class="text-muted small">Evaluation Scheme: Midterm (30) + Final (50) + Assignment (20) = Total (100).
Grading: A = 80–100 (4.00), B = 70–79 (3.00), C = 60–69 (2.00), D = 50–59 (1.00), F = Below 50 (0.00).</p>

<?php if ($semesters): ?>
    <?php foreach ($semesters as $sem => $data): ?>
        <?php $semGpa = $data['credits'] > 0 ? round($data['weighted'] / $data['credits'], 2) : 0.0; ?>
        <div class="d-flex justify-content-between align-items-center mt-4 mb-2">
            <h4 class="fw-bold mb-0">Semester <?= e($sem) ?></h4>
            <span class="badge bg-primary fs-6">Semester GPA: <?= e(number_format($semGpa, 2)) ?></span>
        </div>
        <div class="table-responsive"><table class="table table-striped align-middle">
            <thead><tr>
                <th>Course Code</th><th>Course Title</th><th>Credit Hrs</th>
                <th>Midterm (30)</th><th>Final (50)</th><th>Assignment (20)</th>
                <th>Total (100)</th><th>Grade</th><th>Grade Point</th>
            </tr></thead>
            <tbody>
            <?php foreach ($data['records'] as $m): ?>
                <tr>
                    <td><?= e($m['course_code']) ?></td>
                    <td><?= e($m['course_title']) ?><?php if (!empty($m['is_locked'])): ?> <span class="badge bg-dark">Locked</span><?php endif; ?></td>
                    <td><?= e($m['credit_hours']) ?></td>
                    <td><?= $m['mid_term'] !== null ? e(number_format((float) $m['mid_term'], 2)) : '—' ?></td>
                    <td><?= $m['final_term'] !== null ? e(number_format((float) $m['final_term'], 2)) : '—' ?></td>
                    <td><?= $m['assignment'] !== null ? e(number_format((float) $m['assignment'], 2)) : '—' ?></td>
                    <td><strong><?= $m['total_marks'] !== null ? e(number_format((float) $m['total_marks'], 2)) : '—' ?></strong></td>
                    <td><span class="badge bg-<?= ($m['grade'] ?? '') === 'F' ? 'danger' : 'success' ?>"><?= e($m['grade'] ?? '—') ?></span></td>
                    <td><?= $m['grade_point'] !== null ? e(number_format((float) $m['grade_point'], 2)) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="text-center py-5">
        <h4 class="fw-bold text-muted">No Examination Records Found</h4>
        <p class="text-muted">Your marks will appear here once teachers enter them.</p>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
