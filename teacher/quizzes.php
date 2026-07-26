<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$course_id = (int)($_GET["course_id"] ?? 0);
$message = "";
$error = "";
$edit_quiz = null;

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

if (isset($_GET["edit"])) {
    $qid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT q.* FROM quizzes q JOIN courses c ON c.id = q.course_id WHERE q.id = ? AND c.teacher_id = ? AND q.course_id = ?");
    $stmt->execute([$qid, $teacher_id, $course_id]);
    $edit_quiz = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($action === "add") {
        if ($title === "") {
            $error = "Title is required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO quizzes (course_id, title, description) VALUES (?, ?, ?)");
            $stmt->execute([$course_id, $title, $description]);
            $message = "Quiz created. Add questions next.";
        }
    }

    if ($action === "edit") {
        $qid = (int)($_POST["id"] ?? 0);
        if ($title === "") {
            $error = "Title is required.";
        } else {
            $stmt = $pdo->prepare("UPDATE quizzes q JOIN courses c ON c.id = q.course_id SET q.title = ?, q.description = ? WHERE q.id = ? AND c.teacher_id = ?");
            $stmt->execute([$title, $description, $qid, $teacher_id]);
            $message = "Quiz updated.";
            $edit_quiz = null;
        }
    }
}

if (isset($_GET["delete"])) {
    $qid = (int)$_GET["delete"];
    $stmt = $pdo->prepare("DELETE q FROM quizzes q JOIN courses c ON c.id = q.course_id WHERE q.id = ? AND c.teacher_id = ?");
    $stmt->execute([$qid, $teacher_id]);
    $message = "Quiz deleted.";
}

$stmt = $pdo->prepare("SELECT q.*,
    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
    (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count
    FROM quizzes q WHERE q.course_id = ? ORDER BY q.id DESC");
$stmt->execute([$course_id]);
$quizzes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Quizzes";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Quizzes: <?php echo htmlspecialchars($course["title"]); ?></h1>
<p><a href="/digipadhai/teacher/courses.php">&larr; Back to courses</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_quiz): ?>
<div class="card">
    <h2>Edit Quiz</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_quiz["id"]; ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($edit_quiz["title"]); ?>">
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?php echo htmlspecialchars($edit_quiz["description"]); ?></textarea>
        </div>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/teacher/quizzes.php?course_id=<?php echo $course_id; ?>">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Create Quiz / MCQ Exam</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"></textarea>
        </div>
        <button class="btn" type="submit">Create Quiz</button>
    </form>
</div>

<div class="card">
    <h2>Quiz List</h2>
    <table>
        <tr><th>Title</th><th>Questions</th><th>Attempts</th><th>Actions</th></tr>
        <?php foreach ($quizzes as $q): ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($q["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($q["description"]); ?></span>
            </td>
            <td><?php echo (int)$q["question_count"]; ?></td>
            <td><?php echo (int)$q["attempt_count"]; ?></td>
            <td class="actions">
                <a class="btn btn-small" href="/digipadhai/teacher/quiz_questions.php?quiz_id=<?php echo (int)$q["id"]; ?>">Questions</a>
                <a class="btn btn-small" href="/digipadhai/teacher/quiz_results.php?quiz_id=<?php echo (int)$q["id"]; ?>">Results</a>
                <a class="btn btn-small btn-secondary" href="/digipadhai/teacher/quizzes.php?course_id=<?php echo $course_id; ?>&edit=<?php echo (int)$q["id"]; ?>">Edit</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this quiz?"
                   href="/digipadhai/teacher/quizzes.php?course_id=<?php echo $course_id; ?>&delete=<?php echo (int)$q["id"]; ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($quizzes) === 0): ?>
        <tr><td colspan="4">No quizzes yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
