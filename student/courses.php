<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$page_title = "Browse Courses";
$student_id = current_user_id();
$message = "";
$error = "";

// Legacy free enroll link still works for free courses
if (isset($_GET["enroll"])) {
    $course_id = (int)$_GET["enroll"];
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND is_published = 1");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$course) {
        $error = "Course not available.";
    } elseif ((float)$course["price"] > 0) {
        header("Location: /digipadhai/student/checkout.php?course_id=" . $course_id);
        exit;
    } else {
        try {
            enroll_student($pdo, $course_id, $student_id);
            $message = "Enrolled successfully.";
        } catch (PDOException $e) {
            $error = "You are already enrolled in this course.";
        }
    }
}

$search = trim($_GET["q"] ?? "");
$category = trim($_GET["category"] ?? "");
$sql = "SELECT c.id, c.title, c.description, c.price, c.category, c.level, u.name AS teacher_name
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.is_published = 1";
$params = [];
if ($search !== "") {
    $sql .= " AND c.title LIKE ?";
    $params[] = "%" . $search . "%";
}
if ($category !== "") {
    $sql .= " AND c.category = ?";
    $params[] = $category;
}
$sql .= " ORDER BY c.title";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT course_id FROM enrollments WHERE student_id = ?");
$stmt->execute([$student_id]);
$enrolled_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Browse Courses</h1>
<p class="muted">Or explore the full <a href="/digipadhai/index.php">marketplace catalog</a>.</p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <form method="get">
        <div class="form-group">
            <label>Search by title</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="e.g. Web">
        </div>
        <div class="form-group">
            <label>Category</label>
            <select name="category">
                <option value="">All</option>
                <?php foreach (marketplace_categories() as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? "selected" : ""; ?>><?php echo htmlspecialchars($cat); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Search</button>
        <a class="btn btn-secondary" href="/digipadhai/student/courses.php">Clear</a>
    </form>
</div>

<div class="card">
    <table>
        <tr><th>Course</th><th>Teacher</th><th>Price</th><th>Action</th></tr>
        <?php foreach ($courses as $c): ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($c["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($c["category"]); ?> · <?php echo htmlspecialchars($c["description"]); ?></span>
            </td>
            <td><?php echo htmlspecialchars($c["teacher_name"]); ?></td>
            <td><?php echo course_price_label($c["price"]); ?></td>
            <td>
                <?php if (in_array($c["id"], $enrolled_ids)): ?>
                    <span class="muted">Enrolled</span>
                    <a class="btn btn-small" href="/digipadhai/student/course_view.php?id=<?php echo (int)$c["id"]; ?>">Open</a>
                <?php else: ?>
                    <a class="btn btn-small btn-secondary" href="/digipadhai/course_detail.php?id=<?php echo (int)$c["id"]; ?>">Details</a>
                    <?php if ((float)$c["price"] > 0): ?>
                        <a class="btn btn-small" href="/digipadhai/student/checkout.php?course_id=<?php echo (int)$c["id"]; ?>">Buy</a>
                    <?php else: ?>
                        <a class="btn btn-small" href="/digipadhai/student/courses.php?enroll=<?php echo (int)$c["id"]; ?>">Enroll free</a>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($courses) === 0): ?>
        <tr><td colspan="4">No courses found.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
