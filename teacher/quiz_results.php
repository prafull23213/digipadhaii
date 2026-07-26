<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$quiz_id = (int)($_GET["quiz_id"] ?? 0);

$stmt = $pdo->prepare("SELECT q.*, c.id AS course_id, c.title AS course_title
    FROM quizzes q JOIN courses c ON c.id = q.course_id
    WHERE q.id = ? AND c.teacher_id = ?");
$stmt->execute([$quiz_id, $teacher_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$quiz) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

$stmt = $pdo->prepare("SELECT qa.*, u.name AS student_name, u.email
    FROM quiz_attempts qa
    JOIN users u ON u.id = qa.student_id
    WHERE qa.quiz_id = ?
    ORDER BY qa.submitted_at DESC");
$stmt->execute([$quiz_id]);
$attempts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Quiz Results";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Results: <?php echo htmlspecialchars($quiz["title"]); ?></h1>
<p class="muted">Course: <?php echo htmlspecialchars($quiz["course_title"]); ?></p>
<p><a href="/digipadhai/teacher/quizzes.php?course_id=<?php echo (int)$quiz["course_id"]; ?>">&larr; Back to quizzes</a></p>

<div class="card">
    <table>
        <tr><th>Student</th><th>Email</th><th>Score</th><th>Submitted</th></tr>
        <?php foreach ($attempts as $a): ?>
        <tr>
            <td><?php echo htmlspecialchars($a["student_name"]); ?></td>
            <td><?php echo htmlspecialchars($a["email"]); ?></td>
            <td><strong><?php echo htmlspecialchars($a["score"]); ?></strong> / <?php echo htmlspecialchars($a["total"]); ?></td>
            <td><?php echo htmlspecialchars($a["submitted_at"]); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($attempts) === 0): ?>
        <tr><td colspan="4">No attempts yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
