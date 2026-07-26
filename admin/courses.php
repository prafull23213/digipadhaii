<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$page_title = "All Courses";
$message = "";
$error = "";
$edit_course = null;
$categories = marketplace_categories();
$levels = marketplace_levels();

$teachers = $pdo->query("SELECT id, name FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET["edit"])) {
    $eid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$eid]);
    $edit_course = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $teacher_id = (int)($_POST["teacher_id"] ?? 0);
    $price = (float)($_POST["price"] ?? 0);
    $category = trim($_POST["category"] ?? "General");
    $level = trim($_POST["level"] ?? "All levels");
    $preview_text = trim($_POST["preview_text"] ?? "");
    $is_published = isset($_POST["is_published"]) ? 1 : 0;
    if (!in_array($category, $categories, true)) $category = "General";
    if (!in_array($level, $levels, true)) $level = "All levels";
    if ($price < 0) $price = 0;

    if ($action === "add") {
        if ($title === "" || $teacher_id <= 0) {
            $error = "Title and teacher are required.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO courses (title, description, teacher_id, price, category, level, preview_text, is_published)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $teacher_id, $price, $category, $level, $preview_text !== "" ? $preview_text : null, $is_published]);
            $message = "Course created.";
        }
    }

    if ($action === "edit") {
        $id = (int)($_POST["id"] ?? 0);
        if ($title === "" || $teacher_id <= 0) {
            $error = "Title and teacher are required.";
        } else {
            $stmt = $pdo->prepare("UPDATE courses SET title = ?, description = ?, teacher_id = ?, price = ?, category = ?, level = ?, preview_text = ?, is_published = ? WHERE id = ?");
            $stmt->execute([$title, $description, $teacher_id, $price, $category, $level, $preview_text !== "" ? $preview_text : null, $is_published, $id]);
            $message = "Course updated.";
            $edit_course = null;
        }
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $message = "Course deleted.";
}

$stmt = $pdo->query("SELECT c.*, u.name AS teacher_name,
    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    ORDER BY c.id DESC");
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';

function admin_course_fields($course, $teachers, $categories, $levels) {
    $c = $course ?: ["title"=>"","description"=>"","teacher_id"=>0,"price"=>"0","category"=>"General","level"=>"All levels","preview_text"=>"","is_published"=>1];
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
        <label>Teacher</label>
        <select name="teacher_id" required>
            <option value="">Select teacher</option>
            <?php foreach ($teachers as $t): ?>
            <option value="<?php echo (int)$t["id"]; ?>" <?php echo (int)($c["teacher_id"] ?? 0) === (int)$t["id"] ? "selected" : ""; ?>>
                <?php echo htmlspecialchars($t["name"]); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Price (NPR)</label>
        <input type="number" name="price" min="0" step="0.01" value="<?php echo htmlspecialchars((string)$c["price"]); ?>">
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
        <label>Preview blurb</label>
        <textarea name="preview_text"><?php echo htmlspecialchars($c["preview_text"] ?? ""); ?></textarea>
    </div>
    <div class="form-group">
        <label><input type="checkbox" name="is_published" value="1" <?php echo !empty($c["is_published"]) ? "checked" : ""; ?>> Published</label>
    </div>
    <?php
}
?>

<h1>All Courses</h1>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_course): ?>
<div class="card">
    <h2>Edit Course</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_course["id"]; ?>">
        <?php admin_course_fields($edit_course, $teachers, $categories, $levels); ?>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/admin/courses.php">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Create Course</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <?php admin_course_fields(null, $teachers, $categories, $levels); ?>
        <button class="btn" type="submit">Create</button>
    </form>
</div>

<div class="card">
    <table>
        <tr>
            <th>Title</th>
            <th>Teacher</th>
            <th>Price</th>
            <th>Status</th>
            <th>Students</th>
            <th>Actions</th>
        </tr>
        <?php foreach ($courses as $c): ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($c["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($c["category"]); ?></span>
            </td>
            <td><?php echo htmlspecialchars($c["teacher_name"]); ?></td>
            <td><?php echo course_price_label($c["price"]); ?></td>
            <td><?php echo !empty($c["is_published"]) ? '<span class="badge badge-ok">Live</span>' : '<span class="badge badge-late">Draft</span>'; ?></td>
            <td><?php echo (int)$c["student_count"]; ?></td>
            <td class="actions">
                <a class="btn btn-small btn-secondary" href="/digipadhai/admin/courses.php?edit=<?php echo (int)$c["id"]; ?>">Edit</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this course?"
                   href="/digipadhai/admin/courses.php?delete=<?php echo (int)$c["id"]; ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($courses) === 0): ?>
        <tr><td colspan="6">No courses yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
