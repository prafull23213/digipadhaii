<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$course_id = (int)($_GET["course_id"] ?? 0);
$message = "";
$error = "";
$edit_asg = null;

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

function due_for_input($due) {
    return date("Y-m-d\TH:i", strtotime($due));
}

if (isset($_GET["edit"])) {
    $aid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT a.* FROM assignments a
        JOIN courses c ON c.id = a.course_id
        WHERE a.id = ? AND c.teacher_id = ? AND a.course_id = ?");
    $stmt->execute([$aid, $teacher_id, $course_id]);
    $edit_asg = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $due_date = $_POST["due_date"] ?? "";

    if ($action === "add") {
        if ($title === "" || $due_date === "") {
            $error = "Title and due date are required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO assignments (course_id, title, description, due_date) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, $description, str_replace("T", " ", $due_date)]);
            $message = "Assignment created.";
        }
    }

    if ($action === "edit") {
        $aid = (int)($_POST["id"] ?? 0);
        if ($title === "" || $due_date === "") {
            $error = "Title and due date are required.";
        } else {
            $stmt = $pdo->prepare("UPDATE assignments a
                JOIN courses c ON c.id = a.course_id
                SET a.title = ?, a.description = ?, a.due_date = ?
                WHERE a.id = ? AND c.teacher_id = ?");
            $stmt->execute([$title, $description, str_replace("T", " ", $due_date), $aid, $teacher_id]);
            $message = "Assignment updated.";
            $edit_asg = null;
        }
    }
}

if (isset($_GET["delete"])) {
    $aid = (int)$_GET["delete"];
    $stmt = $pdo->prepare("DELETE a FROM assignments a
        JOIN courses c ON c.id = a.course_id
        WHERE a.id = ? AND c.teacher_id = ?");
    $stmt->execute([$aid, $teacher_id]);
    $message = "Assignment deleted.";
}

$stmt = $pdo->prepare("SELECT a.*,
    (SELECT COUNT(*) FROM submissions s WHERE s.assignment_id = a.id) AS submission_count
    FROM assignments a WHERE a.course_id = ? ORDER BY a.due_date ASC");
$stmt->execute([$course_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Assignments";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Assignments: <?php echo htmlspecialchars($course["title"]); ?></h1>
<p><a href="/digipadhai/teacher/courses.php">&larr; Back to courses</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_asg): ?>
<div class="card">
    <h2>Edit Assignment</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_asg["id"]; ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($edit_asg["title"]); ?>">
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?php echo htmlspecialchars($edit_asg["description"]); ?></textarea>
        </div>
        <div class="form-group">
            <label>Due date</label>
            <input type="datetime-local" name="due_date" required value="<?php echo htmlspecialchars(due_for_input($edit_asg["due_date"])); ?>">
        </div>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/teacher/assignments.php?course_id=<?php echo $course_id; ?>">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Create Assignment</h2>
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
        <div class="form-group">
            <label>Due date</label>
            <input type="datetime-local" name="due_date" required>
        </div>
        <button class="btn" type="submit">Create</button>
    </form>
</div>

<div class="card">
    <h2>Assignment List</h2>
    <table>
        <tr><th>Title</th><th>Due</th><th>Submissions</th><th>Actions</th></tr>
        <?php foreach ($assignments as $a): ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($a["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($a["description"]); ?></span>
            </td>
            <td><?php echo htmlspecialchars($a["due_date"]); ?></td>
            <td><?php echo (int)$a["submission_count"]; ?></td>
            <td class="actions">
                <a class="btn btn-small btn-secondary" href="/digipadhai/teacher/assignments.php?course_id=<?php echo $course_id; ?>&edit=<?php echo (int)$a["id"]; ?>">Edit</a>
                <a class="btn btn-small" href="/digipadhai/teacher/grade.php?assignment_id=<?php echo (int)$a["id"]; ?>">Grade</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this assignment?"
                   href="/digipadhai/teacher/assignments.php?course_id=<?php echo $course_id; ?>&delete=<?php echo (int)$a["id"]; ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($assignments) === 0): ?>
        <tr><td colspan="4">No assignments yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
