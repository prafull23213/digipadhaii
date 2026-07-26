<?php
/**
 * Public marketplace home — browse published courses.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/marketplace.php';

$page_title = "Learn Online";
$page_full_width = true;
$body_class = "page-market";
$q = trim($_GET["q"] ?? "");
$category = trim($_GET["category"] ?? "");
$free_only = isset($_GET["free"]);

$sql = "SELECT c.*, u.name AS teacher_name,
    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count,
    (SELECT AVG(r.rating) FROM course_reviews r WHERE r.course_id = c.id) AS avg_rating,
    (SELECT COUNT(*) FROM course_reviews r WHERE r.course_id = c.id) AS review_count
    FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.is_published = 1";
$params = [];

if ($q !== "") {
    $sql .= " AND (c.title LIKE ? OR c.description LIKE ? OR u.name LIKE ?)";
    $like = "%" . $q . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($category !== "") {
    $sql .= " AND c.category = ?";
    $params[] = $category;
}
if ($free_only) {
    $sql .= " AND c.price <= 0";
}
$sql .= " ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = marketplace_categories();
$logged_in = isset($_SESSION["user_id"]);

require_once __DIR__ . '/includes/header.php';
?>

<section class="market-hero">
    <div class="hero-visual" aria-hidden="true"></div>
    <div class="hero-copy animate-in">
        <p class="brand-mark">Digipadhai</p>
        <h1>Learn beyond the classroom.</h1>
        <p class="hero-sub">SEE, NEB, skills, and coaching courses from verified teachers — preview free, then enroll when you are ready.</p>
        <div class="actions hero-actions">
            <?php if (!$logged_in): ?>
                <a class="btn btn-lg" href="/digipadhai/register.php">Start learning</a>
                <a class="btn btn-lg btn-ghost-light" href="/digipadhai/login.php">Login</a>
            <?php else: ?>
                <a class="btn btn-lg" href="/digipadhai/dashboard.php">Go to Dashboard</a>
                <a class="btn btn-lg btn-ghost-light" href="#course-catalog">Browse courses</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="container catalog-section" id="course-catalog">
    <div class="section-head animate-in delay-1">
        <h2>Explore courses</h2>
        <p class="muted">Filter by exam track or skill area and open any course to preview lessons.</p>
    </div>

    <form method="get" class="market-filters animate-in delay-1">
        <div class="form-group grow">
            <label for="q">Search</label>
            <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Course, topic, or teacher">
        </div>
        <div class="form-group">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? "selected" : ""; ?>>
                    <?php echo htmlspecialchars($cat); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group check-inline">
            <label><input type="checkbox" name="free" value="1" <?php echo $free_only ? "checked" : ""; ?>> Free only</label>
        </div>
        <div class="filter-actions">
            <button class="btn" type="submit">Apply</button>
            <a class="btn btn-secondary" href="/digipadhai/index.php">Reset</a>
        </div>
    </form>

    <div class="course-grid">
        <?php $i = 0; foreach ($courses as $c): $i++; ?>
        <a class="course-card animate-in" style="animation-delay: <?php echo min(0.08 * $i, 0.5); ?>s" href="/digipadhai/course_detail.php?id=<?php echo (int)$c["id"]; ?>">
            <div class="course-card-top">
                <span class="cat-label"><?php echo htmlspecialchars($c["category"]); ?></span>
                <span class="level-label"><?php echo htmlspecialchars($c["level"]); ?></span>
            </div>
            <h3><?php echo htmlspecialchars($c["title"]); ?></h3>
            <p class="card-desc"><?php
                $desc = $c["description"] ?? "";
                echo htmlspecialchars(strlen($desc) > 100 ? substr($desc, 0, 97) . "..." : $desc);
            ?></p>
            <p class="teacher-line">By <?php echo htmlspecialchars($c["teacher_name"]); ?></p>
            <div class="course-card-foot">
                <strong class="price-tag"><?php echo course_price_label($c["price"]); ?></strong>
                <span class="meta-line">
                    <?php if ($c["review_count"] > 0): ?>
                        <?php echo number_format((float)$c["avg_rating"], 1); ?> rating · <?php echo (int)$c["review_count"]; ?>
                    <?php else: ?>
                        New course
                    <?php endif; ?>
                </span>
            </div>
            <span class="card-cta">View course →</span>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (count($courses) === 0): ?>
    <div class="empty-state">
        <p>No courses match your filters. Try another category or clear the search.</p>
        <a class="btn btn-secondary" href="/digipadhai/index.php">Show all courses</a>
    </div>
    <?php endif; ?>
</section>

<?php if (!$logged_in): ?>
<section class="teach-band">
    <div class="container teach-band-inner animate-in">
        <div>
            <h2>Teach on Digipadhai</h2>
            <p>Publish your course, set a price, and earn when students enroll.</p>
        </div>
        <a class="btn btn-lg" href="/digipadhai/register.php?as=teacher">Become a teacher</a>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
