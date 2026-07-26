<?php
/**
 * Public course detail — preview lessons, buy / enroll, reviews.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/marketplace.php';

$course_id = (int)($_GET["id"] ?? 0);
$message = "";
$error = "";

$stmt = $pdo->prepare("SELECT c.*, u.name AS teacher_name
    FROM courses c JOIN users u ON u.id = c.teacher_id
    WHERE c.id = ? AND c.is_published = 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    http_response_code(404);
    $page_title = "Course not found";
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="card"><p>Course not found or not published.</p><a href="/digipadhai/index.php">Back to marketplace</a></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$rating = avg_course_rating($pdo, $course_id);
$enrolled = false;
$uid = null;
$role = null;
if (isset($_SESSION["user_id"])) {
    $uid = (int)$_SESSION["user_id"];
    $role = $_SESSION["role"];
    if ($role === "student") {
        $enrolled = student_is_enrolled($pdo, $course_id, $uid);
    }
}

// Free enroll for students
if ($role === "student" && isset($_GET["enroll_free"]) && (float)$course["price"] <= 0 && !$enrolled) {
    enroll_student($pdo, $course_id, $uid);
    header("Location: /digipadhai/student/course_view.php?id=" . $course_id);
    exit;
}

// Review submit
if ($role === "student" && $enrolled && $_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "review") {
    $stars = (int)($_POST["rating"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");
    if ($stars < 1 || $stars > 5) {
        $error = "Choose a rating from 1 to 5.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO course_reviews (course_id, student_id, rating, comment)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)");
        $stmt->execute([$course_id, $uid, $stars, $comment !== "" ? $comment : null]);
        $message = "Thanks for your review.";
        $rating = avg_course_rating($pdo, $course_id);
    }
}

$stmt = $pdo->prepare("SELECT * FROM materials WHERE course_id = ? ORDER BY is_preview DESC, id ASC");
$stmt->execute([$course_id]);
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT r.*, u.name AS student_name FROM course_reviews r
    JOIN users u ON u.id = r.student_id WHERE r.course_id = ? ORDER BY r.created_at DESC LIMIT 20");
$stmt->execute([$course_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

$my_review = null;
if ($role === "student" && $enrolled) {
    $stmt = $pdo->prepare("SELECT * FROM course_reviews WHERE course_id = ? AND student_id = ?");
    $stmt->execute([$course_id, $uid]);
    $my_review = $stmt->fetch(PDO::FETCH_ASSOC);
}

$page_title = $course["title"];
require_once __DIR__ . '/includes/header.php';
?>

<p class="back-link"><a href="/digipadhai/index.php">&larr; Back to marketplace</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<section class="detail-banner animate-in">
    <span class="cat-label"><?php echo htmlspecialchars($course["category"]); ?></span>
    <h1><?php echo htmlspecialchars($course["title"]); ?></h1>
    <p class="muted">
        By <strong><?php echo htmlspecialchars($course["teacher_name"]); ?></strong>
        · <?php echo htmlspecialchars($course["level"]); ?>
        <?php if ($rating["count"] > 0): ?>
            · <?php echo $rating["avg"]; ?> rating (<?php echo $rating["count"]; ?> reviews)
        <?php endif; ?>
    </p>
</section>

<div class="detail-layout">
    <div>
        <div class="card">
            <h2>About this course</h2>
            <p><?php echo nl2br(htmlspecialchars($course["description"] ?? "")); ?></p>
            <?php if (!empty($course["preview_text"])): ?>
                <p class="alert alert-info" style="margin-top:12px;"><?php echo htmlspecialchars($course["preview_text"]); ?></p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Lessons <?php if (!$enrolled): ?><span class="muted">(preview items are free)</span><?php endif; ?></h2>
            <table>
                <tr><th>Title</th><th>Access</th><th>Resource</th></tr>
                <?php foreach ($materials as $m): ?>
                <?php
                    $is_preview = !empty($m["is_preview"]);
                    $can_open = $enrolled || $is_preview || $role === "admin" || ($role === "teacher" && (int)$course["teacher_id"] === (int)$uid);
                ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($m["title"]); ?>
                        <?php if ($is_preview): ?> <span class="badge badge-ok">Free preview</span><?php endif; ?>
                    </td>
                    <td><?php echo $can_open ? "Available" : "Locked — enroll to unlock"; ?></td>
                    <td>
                        <?php if ($can_open): ?>
                            <?php if (!empty($m["file_path"])): ?>
                                <a href="/digipadhai/download.php?type=material&id=<?php echo (int)$m["id"]; ?>">Download</a>
                            <?php endif; ?>
                            <?php if (!empty($m["link_url"])): ?>
                                <?php if (!empty($m["file_path"])) echo " | "; ?>
                                <a href="<?php echo htmlspecialchars($m["link_url"]); ?>" target="_blank" rel="noopener">Open</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($materials) === 0): ?>
                <tr><td colspan="3">No lessons yet.</td></tr>
                <?php endif; ?>
            </table>
        </div>

        <div class="card">
            <h2>Student reviews</h2>
            <?php if ($role === "student" && $enrolled): ?>
            <form method="post" class="needs-validate" style="margin-bottom:16px;">
                <input type="hidden" name="action" value="review">
                <div class="form-group">
                    <label>Your rating</label>
                    <select name="rating" required>
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?php echo $i; ?>" <?php echo ($my_review && (int)$my_review["rating"] === $i) ? "selected" : ""; ?>>
                            <?php echo $i; ?> star<?php echo $i > 1 ? "s" : ""; ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Comment (optional)</label>
                    <textarea name="comment"><?php echo htmlspecialchars($my_review["comment"] ?? ""); ?></textarea>
                </div>
                <button class="btn btn-small" type="submit"><?php echo $my_review ? "Update review" : "Submit review"; ?></button>
            </form>
            <?php endif; ?>
            <?php foreach ($reviews as $r): ?>
            <div class="review-item">
                <strong><?php echo htmlspecialchars($r["student_name"]); ?></strong>
                <span class="muted">★ <?php echo (int)$r["rating"]; ?> — <?php echo htmlspecialchars($r["created_at"]); ?></span>
                <?php if (!empty($r["comment"])): ?>
                    <p><?php echo nl2br(htmlspecialchars($r["comment"])); ?></p>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php if (count($reviews) === 0): ?>
                <p class="muted">No reviews yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <aside class="buy-card card animate-in delay-1">
        <p class="muted" style="margin-bottom:4px;">Course fee</p>
        <p class="price-tag big"><?php echo course_price_label($course["price"]); ?></p>
        <div class="actions" style="margin-top:0; margin-bottom:10px;">
        <?php if ($enrolled): ?>
            <span class="badge badge-ok">Enrolled</span>
            <a class="btn" href="/digipadhai/student/course_view.php?id=<?php echo $course_id; ?>">Continue learning</a>
        <?php elseif ($role === "student"): ?>
            <?php if ((float)$course["price"] <= 0): ?>
                <a class="btn" href="/digipadhai/course_detail.php?id=<?php echo $course_id; ?>&enroll_free=1">Enroll for free</a>
            <?php else: ?>
                <a class="btn" href="/digipadhai/student/checkout.php?course_id=<?php echo $course_id; ?>">Buy &amp; enroll</a>
            <?php endif; ?>
        <?php elseif ($role === "teacher" || $role === "admin"): ?>
            <p class="muted">Use a student account to purchase.</p>
        <?php else: ?>
            <a class="btn" href="/digipadhai/login.php">Login to enroll</a>
            <a class="btn btn-secondary" href="/digipadhai/register.php">Register</a>
        <?php endif; ?>
        </div>
        <?php if ($role === "student" && !$enrolled && (float)$course["price"] > 0): ?>
            <p class="muted">Demo checkout (eSewa / Khalti style).</p>
        <?php endif; ?>
        <ul class="buy-points">
            <li>Full materials after enroll</li>
            <li>Quizzes and assignments</li>
            <li>Track lesson progress</li>
        </ul>
    </aside>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
