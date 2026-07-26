<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/db.php';

$page_title = "Dashboard";
$role = $_SESSION["role"];

if ($role === "admin") {
    $users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $pending_count = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
    $courses_count = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $enroll_count = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
    $papers_count = $pdo->query("SELECT COUNT(*) FROM practice_papers")->fetchColumn();
    $revenue = 0;
    try {
        $revenue = (float)$pdo->query("SELECT COALESCE(SUM(platform_fee),0) FROM payments WHERE status = 'paid'")->fetchColumn();
    } catch (PDOException $e) { /* upgrade not run */ }
} elseif ($role === "teacher") {
    $tid = current_user_id();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE teacher_id = ?");
    $stmt->execute([$tid]);
    $courses_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments e
        JOIN courses c ON c.id = e.course_id WHERE c.teacher_id = ?");
    $stmt->execute([$tid]);
    $enroll_count = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions s
        JOIN assignments a ON a.id = s.assignment_id
        JOIN courses c ON c.id = a.course_id
        WHERE c.teacher_id = ? AND s.marks IS NULL");
    $stmt->execute([$tid]);
    $pending_grades = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM quizzes q JOIN courses c ON c.id = q.course_id WHERE c.teacher_id = ?");
    $stmt->execute([$tid]);
    $quiz_count = $stmt->fetchColumn();

    $earnings = 0;
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(teacher_earning),0) FROM payments WHERE teacher_id = ? AND status = 'paid'");
        $stmt->execute([$tid]);
        $earnings = (float)$stmt->fetchColumn();
    } catch (PDOException $e) { }
} else {
    $sid = current_user_id();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ?");
    $stmt->execute([$sid]);
    $my_courses = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE student_id = ?");
    $stmt->execute([$sid]);
    $my_subs = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM submissions WHERE student_id = ? AND marks IS NOT NULL");
    $stmt->execute([$sid]);
    $graded = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE student_id = ?");
    $stmt->execute([$sid]);
    $quiz_attempts = $stmt->fetchColumn();
}

require_once __DIR__ . '/includes/marketplace.php';
require_once __DIR__ . '/includes/header.php';
?>

<h1>Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></h1>
<p class="muted">You are logged in as <strong><?php echo htmlspecialchars($role); ?></strong>. <a href="/digipadhai/index.php">Open marketplace</a></p>

<div class="stats">
<?php if ($role === "admin"): ?>
    <div class="stat"><strong><?php echo (int)$users_count; ?></strong>Users</div>
    <div class="stat"><strong><?php echo (int)$pending_count; ?></strong>Pending Approvals</div>
    <div class="stat"><strong><?php echo (int)$courses_count; ?></strong>Courses</div>
    <div class="stat"><strong><?php echo format_npr($revenue); ?></strong>Platform fees</div>
<?php elseif ($role === "teacher"): ?>
    <div class="stat"><strong><?php echo (int)$courses_count; ?></strong>My Courses</div>
    <div class="stat"><strong><?php echo (int)$enroll_count; ?></strong>Students Enrolled</div>
    <div class="stat"><strong><?php echo (int)$pending_grades; ?></strong>Pending Grades</div>
    <div class="stat"><strong><?php echo format_npr($earnings); ?></strong>Earnings</div>
<?php else: ?>
    <div class="stat"><strong><?php echo (int)$my_courses; ?></strong>My Courses</div>
    <div class="stat"><strong><?php echo (int)$my_subs; ?></strong>Submissions</div>
    <div class="stat"><strong><?php echo (int)$graded; ?></strong>Graded</div>
    <div class="stat"><strong><?php echo (int)$quiz_attempts; ?></strong>Quiz Attempts</div>
<?php endif; ?>
</div>

<div class="card">
    <h2>Quick links</h2>
    <div class="actions">
        <?php if ($role === "admin"): ?>
            <a class="btn" href="/digipadhai/admin/users.php">Manage Users</a>
            <a class="btn btn-secondary" href="/digipadhai/admin/courses.php">Manage Courses</a>
            <a class="btn btn-secondary" href="/digipadhai/admin/payments.php">Payments</a>
            <a class="btn btn-secondary" href="/digipadhai/practice_papers.php">Practice Papers</a>
        <?php elseif ($role === "teacher"): ?>
            <a class="btn" href="/digipadhai/teacher/courses.php">Manage My Courses</a>
            <a class="btn btn-secondary" href="/digipadhai/teacher/earnings.php">My Earnings</a>
            <a class="btn btn-secondary" href="/digipadhai/practice_papers.php">Practice Papers</a>
        <?php else: ?>
            <a class="btn" href="/digipadhai/index.php">Marketplace</a>
            <a class="btn btn-secondary" href="/digipadhai/student/my_courses.php">My Learning</a>
            <a class="btn btn-secondary" href="/digipadhai/student/grades.php">My Grades</a>
            <a class="btn btn-secondary" href="/digipadhai/practice_papers.php">Practice Papers</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
