<?php
/**
 * Student checkout — paid course purchase (demo payment gateway).
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$student_id = current_user_id();
$course_id = (int)($_GET["course_id"] ?? $_POST["course_id"] ?? 0);
$error = "";
$message = "";

$stmt = $pdo->prepare("SELECT c.*, u.name AS teacher_name FROM courses c
    JOIN users u ON u.id = c.teacher_id
    WHERE c.id = ? AND c.is_published = 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    header("Location: /digipadhai/index.php");
    exit;
}

if (student_is_enrolled($pdo, $course_id, $student_id)) {
    header("Location: /digipadhai/student/course_view.php?id=" . $course_id);
    exit;
}

$price = (float)$course["price"];
if ($price <= 0) {
    enroll_student($pdo, $course_id, $student_id);
    header("Location: /digipadhai/student/course_view.php?id=" . $course_id);
    exit;
}

list($fee, $teacher_earn) = split_payment($price);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $method = $_POST["method"] ?? "demo";
    if (!in_array($method, ["demo", "esewa", "khalti"], true)) {
        $method = "demo";
    }

    try {
        $pdo->beginTransaction();
        $ref = strtoupper($method) . "-" . time() . "-" . bin2hex(random_bytes(3));
        $stmt = $pdo->prepare("INSERT INTO payments
            (course_id, student_id, teacher_id, amount, platform_fee, teacher_earning, method, status, transaction_ref, paid_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'paid', ?, NOW())");
        $stmt->execute([
            $course_id,
            $student_id,
            (int)$course["teacher_id"],
            $price,
            $fee,
            $teacher_earn,
            $method,
            $ref,
        ]);
        enroll_student($pdo, $course_id, $student_id);
        $pdo->commit();
        header("Location: /digipadhai/student/course_view.php?id=" . $course_id . "&paid=1");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Payment could not be completed. Try again.";
    }
}

$page_title = "Checkout";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Checkout</h1>
<p><a href="/digipadhai/course_detail.php?id=<?php echo $course_id; ?>">&larr; Back to course</a></p>

<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <h2><?php echo htmlspecialchars($course["title"]); ?></h2>
    <p class="muted">Teacher: <?php echo htmlspecialchars($course["teacher_name"]); ?></p>
    <p><strong>Amount due: <?php echo format_npr($price); ?></strong></p>
    <p class="muted">Platform fee (<?php echo (int)PLATFORM_FEE_PERCENT; ?>%): <?php echo format_npr($fee); ?> · Teacher earns: <?php echo format_npr($teacher_earn); ?></p>

    <div class="alert alert-info">
        This is a <strong>demo payment</strong> for Digipadhai (no real money). Choose a method to simulate eSewa / Khalti / card.
    </div>

    <form method="post">
        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
        <div class="form-group">
            <label>Payment method</label>
            <select name="method" required>
                <option value="esewa">eSewa (demo)</option>
                <option value="khalti">Khalti (demo)</option>
                <option value="demo">Demo wallet</option>
            </select>
        </div>
        <button class="btn" type="submit">Pay <?php echo format_npr($price); ?> &amp; enroll</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
