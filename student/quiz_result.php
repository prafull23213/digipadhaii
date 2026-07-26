<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';

$student_id = current_user_id();
$quiz_id = (int)($_GET["quiz_id"] ?? 0);

$stmt = $pdo->prepare("SELECT q.*, c.id AS course_id, c.title AS course_title
    FROM quizzes q
    JOIN courses c ON c.id = q.course_id
    JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
    WHERE q.id = ?");
$stmt->execute([$student_id, $quiz_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$quiz) {
    header("Location: /digipadhai/student/my_courses.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?");
$stmt->execute([$quiz_id, $student_id]);
$attempt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attempt) {
    header("Location: /digipadhai/student/quiz_take.php?quiz_id=" . $quiz_id);
    exit;
}

$stmt = $pdo->prepare("SELECT qq.*, qa.selected_option, qa.is_correct
    FROM quiz_questions qq
    LEFT JOIN quiz_answers qa ON qa.question_id = qq.id AND qa.attempt_id = ?
    WHERE qq.quiz_id = ?
    ORDER BY qq.id ASC");
$stmt->execute([$attempt["id"], $quiz_id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Quiz Result";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Result: <?php echo htmlspecialchars($quiz["title"]); ?></h1>
<p class="muted">Course: <?php echo htmlspecialchars($quiz["course_title"]); ?></p>
<p><a href="/digipadhai/student/course_view.php?id=<?php echo (int)$quiz["course_id"]; ?>">&larr; Back to course</a></p>

<div class="stats">
    <div class="stat"><strong><?php echo htmlspecialchars($attempt["score"]); ?></strong>Your score</div>
    <div class="stat"><strong><?php echo htmlspecialchars($attempt["total"]); ?></strong>Total marks</div>
    <div class="stat"><strong><?php echo $attempt["total"] > 0 ? round(($attempt["score"] / $attempt["total"]) * 100) : 0; ?>%</strong>Percentage</div>
</div>

<div class="card">
    <h2>Review</h2>
    <?php $n = 1; foreach ($details as $d): ?>
    <div class="card" style="background:#f8fafb;">
        <p><strong>Q<?php echo $n++; ?>.</strong> <?php echo htmlspecialchars($d["question_text"]); ?></p>
        <p>Your answer: <strong><?php echo htmlspecialchars($d["selected_option"] ?? "-"); ?></strong>
            <?php if (!empty($d["is_correct"])): ?>
                <span class="badge badge-ok">Correct</span>
            <?php else: ?>
                <span class="badge badge-late">Incorrect</span>
                — Correct: <strong><?php echo htmlspecialchars($d["correct_option"]); ?></strong>
            <?php endif; ?>
        </p>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
