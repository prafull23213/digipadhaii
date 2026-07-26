<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$page_title = "My Learning";
$student_id = current_user_id();

$stmt = $pdo->prepare("SELECT c.id, c.title, c.description, c.category, u.name AS teacher_name, e.enrolled_at
    FROM enrollments e
    JOIN courses c ON c.id = e.course_id
    JOIN users u ON u.id = c.teacher_id
    WHERE e.student_id = ?
    ORDER BY e.enrolled_at DESC");
$stmt->execute([$student_id]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>My Learning</h1>
<p class="muted">Courses you purchased or joined for free.</p>

<div class="card">
    <table>
        <tr><th>Course</th><th>Teacher</th><th>Progress</th><th>Enrolled</th><th>Action</th></tr>
        <?php foreach ($courses as $c): ?>
        <?php $pct = course_progress_percent($pdo, (int)$c["id"], $student_id); ?>
        <tr>
            <td>
                <strong><?php echo htmlspecialchars($c["title"]); ?></strong><br>
                <span class="muted"><?php echo htmlspecialchars($c["category"] ?? ""); ?></span>
            </td>
            <td><?php echo htmlspecialchars($c["teacher_name"]); ?></td>
            <td>
                <div class="progress-bar compact"><span style="width:<?php echo $pct; ?>%"></span></div>
                <?php echo $pct; ?>%
            </td>
            <td><?php echo htmlspecialchars($c["enrolled_at"]); ?></td>
            <td><a class="btn btn-small" href="/digipadhai/student/course_view.php?id=<?php echo (int)$c["id"]; ?>">Continue</a></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($courses) === 0): ?>
        <tr><td colspan="5">You are not enrolled yet. <a href="/digipadhai/index.php">Browse marketplace</a></td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
