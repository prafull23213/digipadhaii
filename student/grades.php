<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';

$page_title = "My Grades";
$student_id = current_user_id();

$stmt = $pdo->prepare("SELECT s.id, s.marks, s.feedback, s.submitted_at, s.file_path, s.is_late,
    a.title AS assignment_title, c.title AS course_title
    FROM submissions s
    JOIN assignments a ON a.id = s.assignment_id
    JOIN courses c ON c.id = a.course_id
    WHERE s.student_id = ?
    ORDER BY s.submitted_at DESC");
$stmt->execute([$student_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT qa.score, qa.total, qa.submitted_at, q.title AS quiz_title, c.title AS course_title
    FROM quiz_attempts qa
    JOIN quizzes q ON q.id = qa.quiz_id
    JOIN courses c ON c.id = q.course_id
    WHERE qa.student_id = ?
    ORDER BY qa.submitted_at DESC");
$stmt->execute([$student_id]);
$quiz_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>My Grades</h1>

<div class="card">
    <h2>Assignment Grades</h2>
    <table>
        <tr>
            <th>Course</th>
            <th>Assignment</th>
            <th>Submitted</th>
            <th>Marks</th>
            <th>Feedback</th>
            <th>File</th>
        </tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?php echo htmlspecialchars($r["course_title"]); ?></td>
            <td>
                <?php echo htmlspecialchars($r["assignment_title"]); ?>
                <?php if (!empty($r["is_late"])): ?> <span class="badge badge-late">Late</span><?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($r["submitted_at"]); ?></td>
            <td><?php echo $r["marks"] !== null ? htmlspecialchars($r["marks"]) : "Pending"; ?></td>
            <td><?php echo htmlspecialchars($r["feedback"] ?? "-"); ?></td>
            <td><a href="/digipadhai/download.php?type=submission&id=<?php echo (int)$r["id"]; ?>">View</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($rows) === 0): ?>
        <tr><td colspan="6">No submissions yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="card">
    <h2>Quiz Scores</h2>
    <table>
        <tr><th>Course</th><th>Quiz</th><th>Score</th><th>Submitted</th></tr>
        <?php foreach ($quiz_rows as $r): ?>
        <tr>
            <td><?php echo htmlspecialchars($r["course_title"]); ?></td>
            <td><?php echo htmlspecialchars($r["quiz_title"]); ?></td>
            <td><strong><?php echo htmlspecialchars($r["score"]); ?></strong> / <?php echo htmlspecialchars($r["total"]); ?></td>
            <td><?php echo htmlspecialchars($r["submitted_at"]); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($quiz_rows) === 0): ?>
        <tr><td colspan="4">No quiz attempts yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
