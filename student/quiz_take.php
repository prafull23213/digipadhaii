<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';

$student_id = current_user_id();
$quiz_id = (int)($_GET["quiz_id"] ?? 0);
$error = "";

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

// Already attempted?
$stmt = $pdo->prepare("SELECT id FROM quiz_attempts WHERE quiz_id = ? AND student_id = ?");
$stmt->execute([$quiz_id, $student_id]);
if ($stmt->fetch()) {
    header("Location: /digipadhai/student/quiz_result.php?quiz_id=" . $quiz_id);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($questions) === 0) {
    header("Location: /digipadhai/student/course_view.php?id=" . (int)$quiz["course_id"]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $answers = $_POST["answer"] ?? [];
    $score = 0;
    $total = 0;

    try {
        $pdo->beginTransaction();
        $insAttempt = $pdo->prepare("INSERT INTO quiz_attempts (quiz_id, student_id, score, total) VALUES (?, ?, 0, 0)");
        $insAttempt->execute([$quiz_id, $student_id]);
        $attempt_id = (int)$pdo->lastInsertId();

        $insAns = $pdo->prepare("INSERT INTO quiz_answers (attempt_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?)");

        foreach ($questions as $q) {
            $total += (float)$q["marks"];
            $selected = $answers[$q["id"]] ?? "";
            if (!in_array($selected, ["A", "B", "C", "D"], true)) {
                throw new Exception("Please answer all questions.");
            }
            $correct = $selected === $q["correct_option"] ? 1 : 0;
            if ($correct) {
                $score += (float)$q["marks"];
            }
            $insAns->execute([$attempt_id, $q["id"], $selected, $correct]);
        }

        $upd = $pdo->prepare("UPDATE quiz_attempts SET score = ?, total = ? WHERE id = ?");
        $upd->execute([$score, $total, $attempt_id]);
        $pdo->commit();

        header("Location: /digipadhai/student/quiz_result.php?quiz_id=" . $quiz_id);
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$page_title = "Take Quiz";
require_once __DIR__ . '/../includes/header.php';
?>

<h1><?php echo htmlspecialchars($quiz["title"]); ?></h1>
<p class="muted">Course: <?php echo htmlspecialchars($quiz["course_title"]); ?></p>
<p><?php echo nl2br(htmlspecialchars($quiz["description"] ?? "")); ?></p>
<p><a href="/digipadhai/student/course_view.php?id=<?php echo (int)$quiz["course_id"]; ?>">&larr; Back to course</a></p>

<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <form method="post" class="needs-validate">
        <?php $n = 1; foreach ($questions as $q): ?>
        <div class="card" style="background:#f8fafb;">
            <p><strong>Q<?php echo $n++; ?>.</strong> <?php echo htmlspecialchars($q["question_text"]); ?>
                <span class="muted">(<?php echo htmlspecialchars($q["marks"]); ?> mark<?php echo (float)$q["marks"] == 1 ? "" : "s"; ?>)</span>
            </p>
            <?php foreach (["A" => $q["option_a"], "B" => $q["option_b"], "C" => $q["option_c"], "D" => $q["option_d"]] as $key => $text): ?>
            <label style="display:block;font-weight:normal;margin:6px 0;">
                <input type="radio" name="answer[<?php echo (int)$q["id"]; ?>]" value="<?php echo $key; ?>" required>
                <?php echo $key; ?>. <?php echo htmlspecialchars($text); ?>
            </label>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <button class="btn" type="submit">Submit Quiz (auto-score)</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
