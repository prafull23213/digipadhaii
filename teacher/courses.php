<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$page_title = "My Courses";
$teacher_id = current_user_id();
$message = "";
$error = "";
$edit_course = null;
$categories = marketplace_categories();
$levels = marketplace_levels();

if (isset($_GET["edit"])) {
    $eid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$eid, $teacher_id]);
    $edit_course = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = (float)($_POST["price"] ?? 0);
    $category = trim($_POST["category"] ?? "General");
    $level = trim($_POST["level"] ?? "All levels");
    $preview_text = trim($_POST["preview_text"] ?? "");
    $is_published = isset($_POST["is_published"]) ? 1 : 0;

    if (!in_array($category, $categories, true)) {
        $category = "General";
    }
    if (!in_array($level, $levels, true)) {
        $level = "All levels";
    }
    if ($price < 0) {
        $price = 0;
    }

    if ($action === "add") {
        if ($title === "") {
            $error = "Title is required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO courses (title, description, teacher_id, price, category, level, preview_text, is_published)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $teacher_id, $price, $category, $level, $preview_text !== "" ? $preview_text : null, $is_published]);
            $message = "Course created.";
        }
    }

    if ($action === "edit") {
        $id = (int)($_POST["id"] ?? 0);
        if ($title === "") {
            $error = "Title is required.";
        } else {
            $stmt = $pdo->prepare("UPDATE courses SET title = ?, description = ?, price = ?, category = ?, level = ?, preview_text = ?, is_published = ?
                WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$title, $description, $price, $category, $level, $preview_text !== "" ? $preview_text : null, $is_published, $id, $teacher_id]);
            $message = "Course updated.";
            $edit_course = null;
        }
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$id, $teacher_id]);
    $message = "Course deleted.";
}

$stmt = $pdo->prepare("SELECT c.*,
    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
    FROM courses c WHERE c.teacher_id = ? ORDER BY c.id DESC");
$stmt->execute([$teacher_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';

function course_form_fields($course, $categories, $levels) {
    $c = $course ?: [
        "title" => "", "description" => "", "price" => "0", "category" => "General",
        "level" => "All levels", "preview_text" => "", "is_published" => 1,
    ];
    ?>
    <div class="form-group">
        <label>Title</label>
        <input type="text" name="title" required value="<?php echo htmlspecialchars($c["title"]); ?>">
    </div>
    <div class="form-group">
        <label>Description</label>
        <textarea name="description"><?php echo htmlspecialchars($c["description"] ?? ""); ?></textarea>
    </div>
    <div class="form-group">
        <label>Price (NPR) — use 0 for free</label>
        <input type="number" name="price" min="0" step="0.01" required value="<?php echo htmlspecialchars((string)$c["price"]); ?>">
    </div>
    <div class="form-group">
        <label>Category</label>
        <select name="category">
            <?php foreach ($categories as $cat): ?>
            <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo ($c["category"] ?? "") === $cat ? "selected" : ""; ?>><?php echo htmlspecialchars($cat); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Level</label>
        <select name="level">
            <?php foreach ($levels as $lv): ?>
            <option value="<?php echo htmlspecialchars($lv); ?>" <?php echo ($c["level"] ?? "") === $lv ? "selected" : ""; ?>><?php echo htmlspecialchars($lv); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Preview blurb (shown on marketplace)</label>
        <textarea name="preview_text"><?php echo htmlspecialchars($c["preview_text"] ?? ""); ?></textarea>
    </div>
    <div class="form-group">
        <label><input type="checkbox" name="is_published" value="1" <?php echo !empty($c["is_published"]) ? "checked" : ""; ?>> Published on marketplace</label>
    </div>
    <?php
}
?>

<h1>My Courses</h1>
<p class="muted">Sell courses on the Digipadhai marketplace. Price them, publish, and mark free preview lessons in Materials.</p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_course): ?>
<div class="card">
    <h2>Edit Course</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_course["id"]; ?>">
        <?php course_form_fields($edit_course, $categories, $levels); ?>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/teacher/courses.php">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Create Course</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <?php course_form_fields(null, $categories, $levels); ?>
        <button class="btn" type="submit">Create</button>
    </form>
</div>

<div class="card">
    <h2>Course List</h2>
    <table>
        <tr>
            <th>Title</th>
            <th>Price</th>
            <th>Status</th>
            <th>Students</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($courses as $c): ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($c["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($c["category"]); ?> · <?php echo htmlspecialchars($c["level"]); ?></span>
            </td>
            <td><?php echo course_price_label($c["price"]); ?></td>
            <td><?php echo !empty($c["is_published"]) ? '<span class="badge badge-ok">Published</span>' : '<span class="badge badge-late">Draft</span>'; ?></td>
            <td><?php echo (int)$c["student_count"]; ?></td>
            <td class="actions">
                <a class="btn btn-small btn-secondary" href="/digipadhai/teacher/courses.php?edit=<?php echo (int)$c["id"]; ?>">Edit</a>
                <a class="btn btn-small" href="/digipadhai/teacher/materials.php?course_id=<?php echo (int)$c["id"]; ?>">Materials</a>
                <a class="btn btn-small" href="/digipadhai/teacher/assignments.php?course_id=<?php echo (int)$c["id"]; ?>">Assignments</a>
                <a class="btn btn-small" href="/digipadhai/teacher/announcements.php?course_id=<?php echo (int)$c["id"]; ?>">Announce</a>
                <a class="btn btn-small" href="/digipadhai/teacher/quizzes.php?course_id=<?php echo (int)$c["id"]; ?>">Quizzes</a>
                <a class="btn btn-small" href="/digipadhai/teacher/attendance.php?course_id=<?php echo (int)$c["id"]; ?>">Attendance</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this course?"
                   href="/digipadhai/teacher/courses.php?delete=<?php echo (int)$c["id"]; ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($courses) === 0): ?>
        <tr><td colspan="5">No courses yet. Create one above.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
