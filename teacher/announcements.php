<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$course_id = (int)($_GET["course_id"] ?? 0);
$message = "";
$error = "";
$edit_row = null;

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

if (isset($_GET["edit"])) {
    $aid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT a.* FROM announcements a
        JOIN courses c ON c.id = a.course_id
        WHERE a.id = ? AND c.teacher_id = ? AND a.course_id = ?");
    $stmt->execute([$aid, $teacher_id, $course_id]);
    $edit_row = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $body = trim($_POST["body"] ?? "");

    if ($action === "add") {
        if ($title === "" || $body === "") {
            $error = "Title and message are required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO announcements (course_id, title, body, created_by) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course_id, $title, $body, $teacher_id]);
            $message = "Announcement posted.";
        }
    }

    if ($action === "edit") {
        $aid = (int)($_POST["id"] ?? 0);
        if ($title === "" || $body === "") {
            $error = "Title and message are required.";
        } else {
            $stmt = $pdo->prepare("UPDATE announcements a
                JOIN courses c ON c.id = a.course_id
                SET a.title = ?, a.body = ?
                WHERE a.id = ? AND c.teacher_id = ?");
            $stmt->execute([$title, $body, $aid, $teacher_id]);
            $message = "Announcement updated.";
            $edit_row = null;
        }
    }
}

if (isset($_GET["delete"])) {
    $aid = (int)$_GET["delete"];
    $stmt = $pdo->prepare("DELETE a FROM announcements a
        JOIN courses c ON c.id = a.course_id
        WHERE a.id = ? AND c.teacher_id = ?");
    $stmt->execute([$aid, $teacher_id]);
    $message = "Announcement deleted.";
}

$stmt = $pdo->prepare("SELECT * FROM announcements WHERE course_id = ? ORDER BY created_at DESC");
$stmt->execute([$course_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Announcements";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Announcements: <?php echo htmlspecialchars($course["title"]); ?></h1>
<p><a href="/digipadhai/teacher/courses.php">&larr; Back to courses</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_row): ?>
<div class="card">
    <h2>Edit Announcement</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_row["id"]; ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($edit_row["title"]); ?>">
        </div>
        <div class="form-group">
            <label>Message</label>
            <textarea name="body" required><?php echo htmlspecialchars($edit_row["body"]); ?></textarea>
        </div>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/teacher/announcements.php?course_id=<?php echo $course_id; ?>">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Post Announcement</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required>
        </div>
        <div class="form-group">
            <label>Message</label>
            <textarea name="body" required></textarea>
        </div>
        <button class="btn" type="submit">Post</button>
    </form>
</div>

<div class="card">
    <h2>Posted</h2>
    <?php if (count($rows) === 0): ?>
        <p class="muted">No announcements yet.</p>
    <?php else: ?>
        <?php foreach ($rows as $r): ?>
        <div class="card" style="background:#f8fafb;">
            <strong><?php echo htmlspecialchars($r["title"]); ?></strong>
            <span class="muted"> — <?php echo htmlspecialchars($r["created_at"]); ?></span>
            <p><?php echo nl2br(htmlspecialchars($r["body"])); ?></p>
            <div class="actions">
                <a class="btn btn-small btn-secondary" href="/digipadhai/teacher/announcements.php?course_id=<?php echo $course_id; ?>&edit=<?php echo (int)$r["id"]; ?>">Edit</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this announcement?"
                   href="/digipadhai/teacher/announcements.php?course_id=<?php echo $course_id; ?>&delete=<?php echo (int)$r["id"]; ?>">Delete</a>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
