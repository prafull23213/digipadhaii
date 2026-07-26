<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$quiz_id = (int)($_GET["quiz_id"] ?? 0);
$message = "";
$error = "";
$edit_q = null;

$stmt = $pdo->prepare("SELECT q.*, c.id AS course_id, c.title AS course_title
    FROM quizzes q JOIN courses c ON c.id = q.course_id
    WHERE q.id = ? AND c.teacher_id = ?");
$stmt->execute([$quiz_id, $teacher_id]);
$quiz = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$quiz) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

if (isset($_GET["edit"])) {
    $qid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE id = ? AND quiz_id = ?");
    $stmt->execute([$qid, $quiz_id]);
    $edit_q = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $question_text = trim($_POST["question_text"] ?? "");
    $option_a = trim($_POST["option_a"] ?? "");
    $option_b = trim($_POST["option_b"] ?? "");
    $option_c = trim($_POST["option_c"] ?? "");
    $option_d = trim($_POST["option_d"] ?? "");
    $correct = $_POST["correct_option"] ?? "";
    $marks = $_POST["marks"] ?? "1";

    if ($question_text === "" || $option_a === "" || $option_b === "" || $option_c === "" || $option_d === "") {
        $error = "Question and all four options are required.";
    } elseif (!in_array($correct, ["A", "B", "C", "D"], true)) {
        $error = "Select the correct option.";
    } elseif (!is_numeric($marks) || (float)$marks <= 0) {
        $error = "Enter valid marks.";
    } else {
        if ($action === "add") {
            $stmt = $pdo->prepare("INSERT INTO quiz_questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, marks)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$quiz_id, $question_text, $option_a, $option_b, $option_c, $option_d, $correct, (float)$marks]);
            $message = "Question added.";
        }
        if ($action === "edit") {
            $qid = (int)($_POST["id"] ?? 0);
            $stmt = $pdo->prepare("UPDATE quiz_questions SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, marks=?
                WHERE id = ? AND quiz_id = ?");
            $stmt->execute([$question_text, $option_a, $option_b, $option_c, $option_d, $correct, (float)$marks, $qid, $quiz_id]);
            $message = "Question updated.";
            $edit_q = null;
        }
    }
}

if (isset($_GET["delete"])) {
    $qid = (int)$_GET["delete"];
    $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE id = ? AND quiz_id = ?");
    $stmt->execute([$qid, $quiz_id]);
    $message = "Question deleted.";
}

$stmt = $pdo->prepare("SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY id ASC");
$stmt->execute([$quiz_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Quiz Questions";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Questions: <?php echo htmlspecialchars($quiz["title"]); ?></h1>
<p class="muted">Course: <?php echo htmlspecialchars($quiz["course_title"]); ?></p>
<p><a href="/digipadhai/teacher/quizzes.php?course_id=<?php echo (int)$quiz["course_id"]; ?>">&larr; Back to quizzes</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_q): ?>
<div class="card">
    <h2>Edit Question</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_q["id"]; ?>">
        <div class="form-group">
            <label>Question</label>
            <textarea name="question_text" required><?php echo htmlspecialchars($edit_q["question_text"]); ?></textarea>
        </div>
        <div class="form-group"><label>Option A</label><input type="text" name="option_a" required value="<?php echo htmlspecialchars($edit_q["option_a"]); ?>"></div>
        <div class="form-group"><label>Option B</label><input type="text" name="option_b" required value="<?php echo htmlspecialchars($edit_q["option_b"]); ?>"></div>
        <div class="form-group"><label>Option C</label><input type="text" name="option_c" required value="<?php echo htmlspecialchars($edit_q["option_c"]); ?>"></div>
        <div class="form-group"><label>Option D</label><input type="text" name="option_d" required value="<?php echo htmlspecialchars($edit_q["option_d"]); ?>"></div>
        <div class="form-group">
            <label>Correct option</label>
            <select name="correct_option" required>
                <?php foreach (["A","B","C","D"] as $opt): ?>
                <option value="<?php echo $opt; ?>" <?php echo $edit_q["correct_option"] === $opt ? "selected" : ""; ?>><?php echo $opt; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Marks</label>
            <input type="number" name="marks" step="0.01" min="0.01" required value="<?php echo htmlspecialchars($edit_q["marks"]); ?>">
        </div>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/teacher/quiz_questions.php?quiz_id=<?php echo $quiz_id; ?>">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Add MCQ Question</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Question</label>
            <textarea name="question_text" required></textarea>
        </div>
        <div class="form-group"><label>Option A</label><input type="text" name="option_a" required></div>
        <div class="form-group"><label>Option B</label><input type="text" name="option_b" required></div>
        <div class="form-group"><label>Option C</label><input type="text" name="option_c" required></div>
        <div class="form-group"><label>Option D</label><input type="text" name="option_d" required></div>
        <div class="form-group">
            <label>Correct option</label>
            <select name="correct_option" required>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
                <option value="D">D</option>
            </select>
        </div>
        <div class="form-group">
            <label>Marks</label>
            <input type="number" name="marks" step="0.01" min="0.01" value="1" required>
        </div>
        <button class="btn" type="submit">Add Question</button>
    </form>
</div>

<div class="card">
    <h2>Questions (<?php echo count($questions); ?>)</h2>
    <?php $n = 1; foreach ($questions as $q): ?>
    <div class="card" style="background:#f8fafb;">
        <strong>Q<?php echo $n++; ?>.</strong> <?php echo htmlspecialchars($q["question_text"]); ?>
        <span class="muted">(<?php echo htmlspecialchars($q["marks"]); ?> mark<?php echo (float)$q["marks"] == 1 ? "" : "s"; ?>)</span>
        <ul>
            <li>A. <?php echo htmlspecialchars($q["option_a"]); ?></li>
            <li>B. <?php echo htmlspecialchars($q["option_b"]); ?></li>
            <li>C. <?php echo htmlspecialchars($q["option_c"]); ?></li>
            <li>D. <?php echo htmlspecialchars($q["option_d"]); ?></li>
        </ul>
        <p><strong>Answer:</strong> <?php echo htmlspecialchars($q["correct_option"]); ?></p>
        <div class="actions">
            <a class="btn btn-small btn-secondary" href="/digipadhai/teacher/quiz_questions.php?quiz_id=<?php echo $quiz_id; ?>&edit=<?php echo (int)$q["id"]; ?>">Edit</a>
            <a class="btn btn-small btn-danger" data-confirm="Delete this question?"
               href="/digipadhai/teacher/quiz_questions.php?quiz_id=<?php echo $quiz_id; ?>&delete=<?php echo (int)$q["id"]; ?>">Delete</a>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (count($questions) === 0): ?>
        <p class="muted">No questions yet.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
