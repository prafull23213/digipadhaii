<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$student_id = current_user_id();
$course_id = (int)($_GET["id"] ?? 0);
$message = "";

$stmt = $pdo->prepare("SELECT c.*, u.name AS teacher_name
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    JOIN enrollments e ON e.course_id = c.id
    WHERE c.id = ? AND e.student_id = ?");
$stmt->execute([$course_id, $student_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header("Location: /digipadhai/student/my_courses.php");
    exit;
}

if (isset($_GET["paid"])) {
    $message = "Payment successful. You are enrolled — start learning!";
}

// Mark lesson complete (for link-based materials)
if (isset($_GET["done_material"])) {
    $mid = (int)$_GET["done_material"];
    $chk = $pdo->prepare("SELECT id FROM materials WHERE id = ? AND course_id = ?");
    $chk->execute([$mid, $course_id]);
    if ($chk->fetchColumn()) {
        $pdo->prepare("INSERT IGNORE INTO material_progress (material_id, student_id) VALUES (?, ?)")->execute([$mid, $student_id]);
        $message = "Lesson marked as done.";
    }
}

$progress = course_progress_percent($pdo, $course_id, $student_id);

$stmt = $pdo->prepare("SELECT * FROM announcements WHERE course_id = ? ORDER BY created_at DESC");
$stmt->execute([$course_id]);
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT m.*,
    (SELECT 1 FROM material_progress mp WHERE mp.material_id = m.id AND mp.student_id = ?) AS done
    FROM materials m WHERE m.course_id = ? ORDER BY m.id ASC");
$stmt->execute([$student_id, $course_id]);
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT a.*,
    (SELECT s.id FROM submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) AS my_submission_id,
    (SELECT s.is_late FROM submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) AS my_is_late
    FROM assignments a
    WHERE a.course_id = ?
    ORDER BY a.due_date ASC");
$stmt->execute([$student_id, $student_id, $course_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT q.*,
    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
    (SELECT qa.score FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ?) AS my_score,
    (SELECT qa.total FROM quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ?) AS my_total
    FROM quizzes q WHERE q.course_id = ? ORDER BY q.id DESC");
$stmt->execute([$student_id, $student_id, $course_id]);
$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT attendance_date, status FROM attendance
    WHERE course_id = ? AND student_id = ? ORDER BY attendance_date DESC LIMIT 10");
$stmt->execute([$course_id, $student_id]);
$my_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = $course["title"];
require_once __DIR__ . '/../includes/header.php';
?>

<h1><?php echo htmlspecialchars($course["title"]); ?></h1>
<p class="muted">Teacher: <?php echo htmlspecialchars($course["teacher_name"]); ?> · <?php echo htmlspecialchars($course["category"] ?? "General"); ?></p>
<p><a href="/digipadhai/student/my_courses.php">&larr; Back to my courses</a>
 · <a href="/digipadhai/course_detail.php?id=<?php echo $course_id; ?>">Course page / reviews</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>

<div class="card">
    <h2>Your progress</h2>
    <div class="progress-bar"><span style="width:<?php echo $progress; ?>%"></span></div>
    <p class="muted"><?php echo $progress; ?>% of lessons completed</p>
</div>

<div class="card">
    <h2>Announcements</h2>
    <?php if (count($announcements) === 0): ?>
        <p class="muted">No announcements yet.</p>
    <?php else: ?>
        <?php foreach ($announcements as $an): ?>
        <div class="card" style="background:#f8fafb;">
            <strong><?php echo htmlspecialchars($an["title"]); ?></strong>
            <span class="muted"> — <?php echo htmlspecialchars($an["created_at"]); ?></span>
            <p><?php echo nl2br(htmlspecialchars($an["body"])); ?></p>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Materials / Lessons</h2>
    <table>
        <tr><th>Title</th><th>Status</th><th>Resource</th></tr>
        <?php foreach ($materials as $m): ?>
        <tr>
            <td><?php echo htmlspecialchars($m["title"]); ?></td>
            <td><?php echo $m["done"] ? '<span class="badge badge-ok">Done</span>' : '<span class="muted">Todo</span>'; ?></td>
            <td>
                <?php if (!empty($m["file_path"])): ?>
                    <a href="/digipadhai/download.php?type=material&id=<?php echo (int)$m["id"]; ?>">Download</a>
                <?php endif; ?>
                <?php if (!empty($m["link_url"])): ?>
                    <?php if (!empty($m["file_path"])) echo " | "; ?>
                    <a href="<?php echo htmlspecialchars($m["link_url"]); ?>" target="_blank" rel="noopener">Open link</a>
                    <?php if (!$m["done"]): ?>
                        | <a href="/digipadhai/student/course_view.php?id=<?php echo $course_id; ?>&done_material=<?php echo (int)$m["id"]; ?>">Mark done</a>
                    <?php endif; ?>
                <?php elseif (!empty($m["file_path"]) && !$m["done"]): ?>
                    <span class="muted"> (auto-marks on download)</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($materials) === 0): ?>
        <tr><td colspan="3">No materials yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="card">
    <h2>Assignments</h2>
    <table>
        <tr><th>Title</th><th>Due</th><th>Status</th><th>Action</th></tr>
        <?php foreach ($assignments as $a): ?>
        <?php
            $past_due = strtotime($a["due_date"]) < time();
            $status = "Not submitted";
            if ($a["my_submission_id"]) {
                $status = !empty($a["my_is_late"]) ? "Submitted (late)" : "Submitted";
            } elseif ($past_due) {
                $status = "Overdue";
            }
        ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($a["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($a["description"]); ?></span>
            </td>
            <td>
                <?php echo htmlspecialchars($a["due_date"]); ?>
                <?php if ($past_due): ?><br><span class="badge badge-late">Past due</span><?php endif; ?>
            </td>
            <td><?php echo $status; ?></td>
            <td>
                <a class="btn btn-small" href="/digipadhai/student/submit.php?assignment_id=<?php echo (int)$a["id"]; ?>">
                    <?php echo $a["my_submission_id"] ? "Update / View" : "Submit"; ?>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($assignments) === 0): ?>
        <tr><td colspan="4">No assignments yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="card">
    <h2>Quizzes / MCQ Exams</h2>
    <table>
        <tr><th>Title</th><th>Questions</th><th>Your score</th><th>Action</th></tr>
        <?php foreach ($quizzes as $q): ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($q["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($q["description"]); ?></span>
            </td>
            <td><?php echo (int)$q["question_count"]; ?></td>
            <td>
                <?php if ($q["my_score"] !== null): ?>
                    <?php echo htmlspecialchars($q["my_score"]); ?> / <?php echo htmlspecialchars($q["my_total"]); ?>
                <?php else: ?>
                    Not attempted
                <?php endif; ?>
            </td>
            <td>
                <?php if ((int)$q["question_count"] === 0): ?>
                    <span class="muted">No questions yet</span>
                <?php elseif ($q["my_score"] !== null): ?>
                    <a class="btn btn-small btn-secondary" href="/digipadhai/student/quiz_result.php?quiz_id=<?php echo (int)$q["id"]; ?>">View result</a>
                <?php else: ?>
                    <a class="btn btn-small" href="/digipadhai/student/quiz_take.php?quiz_id=<?php echo (int)$q["id"]; ?>">Take quiz</a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($quizzes) === 0): ?>
        <tr><td colspan="4">No quizzes yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="card">
    <h2>My Recent Attendance</h2>
    <table>
        <tr><th>Date</th><th>Status</th></tr>
        <?php foreach ($my_attendance as $att): ?>
        <tr>
            <td><?php echo htmlspecialchars($att["attendance_date"]); ?></td>
            <td>
                <?php if ($att["status"] === "present"): ?>
                    <span class="badge badge-ok">Present</span>
                <?php else: ?>
                    <span class="badge badge-late">Absent</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($my_attendance) === 0): ?>
        <tr><td colspan="2">No attendance marked yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
