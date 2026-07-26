<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$assignment_id = (int)($_GET["assignment_id"] ?? 0);
$message = "";
$error = "";

$stmt = $pdo->prepare("SELECT a.*, c.title AS course_title, c.id AS course_id
    FROM assignments a
    JOIN courses c ON c.id = a.course_id
    WHERE a.id = ? AND c.teacher_id = ?");
$stmt->execute([$assignment_id, $teacher_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$assignment) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submission_id = (int)($_POST["submission_id"] ?? 0);
    $marks = $_POST["marks"] ?? "";
    $feedback = trim($_POST["feedback"] ?? "");

    if ($marks === "" || !is_numeric($marks)) {
        $error = "Enter a valid mark.";
    } else {
        $stmt = $pdo->prepare("UPDATE submissions s
            JOIN assignments a ON a.id = s.assignment_id
            JOIN courses c ON c.id = a.course_id
            SET s.marks = ?, s.feedback = ?
            WHERE s.id = ? AND c.teacher_id = ?");
        $stmt->execute([(float)$marks, $feedback, $submission_id, $teacher_id]);
        $message = "Grade saved.";
    }
}

$stmt = $pdo->prepare("SELECT s.*, u.name AS student_name, u.email
    FROM submissions s
    JOIN users u ON u.id = s.student_id
    WHERE s.assignment_id = ?
    ORDER BY s.submitted_at ASC");
$stmt->execute([$assignment_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Grade Submissions";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Grade: <?php echo htmlspecialchars($assignment["title"]); ?></h1>
<p class="muted">Course: <?php echo htmlspecialchars($assignment["course_title"]); ?></p>
<p><a href="/digipadhai/teacher/assignments.php?course_id=<?php echo (int)$assignment["course_id"]; ?>">&larr; Back to assignments</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <?php if (count($submissions) === 0): ?>
        <p>No submissions yet.</p>
    <?php else: ?>
        <?php foreach ($submissions as $s): ?>
        <div class="card" style="background:#f8fafb;">
            <strong><?php echo htmlspecialchars($s["student_name"]); ?></strong>
            (<?php echo htmlspecialchars($s["email"]); ?>)
            <?php if (!empty($s["is_late"])): ?> <span class="badge badge-late">Late</span><?php endif; ?><br>
            Submitted: <?php echo htmlspecialchars($s["submitted_at"]); ?><br>
            File: <a href="/digipadhai/download.php?type=submission&id=<?php echo (int)$s["id"]; ?>">Download</a>

            <form method="post" style="margin-top:12px;" class="needs-validate">
                <input type="hidden" name="submission_id" value="<?php echo (int)$s["id"]; ?>">
                <div class="form-group">
                    <label>Marks</label>
                    <input type="number" name="marks" step="0.01" min="0" max="100"
                           value="<?php echo htmlspecialchars((string)($s["marks"] ?? "")); ?>" required>
                </div>
                <div class="form-group">
                    <label>Feedback</label>
                    <textarea name="feedback"><?php echo htmlspecialchars($s["feedback"] ?? ""); ?></textarea>
                </div>
                <button class="btn btn-small" type="submit">Save Grade</button>
            </form>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
