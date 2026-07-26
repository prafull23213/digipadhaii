<?php
/**
 * Enroll every student in every course.
 * Run once: php enroll_all.php  OR open in browser and click button.
 */
require_once __DIR__ . '/config/db.php';

$isCli = (PHP_SAPI === 'cli');
$run = $isCli || ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$message = '';
$error = '';

if ($run) {
    try {
        $students = $pdo->query("SELECT id FROM users WHERE role = 'student'")->fetchAll(PDO::FETCH_COLUMN);
        $courses = $pdo->query("SELECT id FROM courses")->fetchAll(PDO::FETCH_COLUMN);

        $enroll = $pdo->prepare("INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)");
        $added = 0;

        foreach ($students as $sid) {
            foreach ($courses as $cid) {
                $enroll->execute([(int)$cid, (int)$sid]);
                $added += $enroll->rowCount();
            }
        }

        $total = $pdo->query("SELECT COUNT(*) FROM enrollments")->fetchColumn();
        $message = "Done. Students: " . count($students) . ", Courses: " . count($courses) . ", New enrollments: $added, Total enrollments: $total.";
    } catch (PDOException $e) {
        $error = $e->getMessage();
    }
}

if ($isCli) {
    echo ($error ? "ERROR: $error" : $message) . PHP_EOL;
    exit($error ? 1 : 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Enroll All - Digipadhai</title>
    <link rel="stylesheet" href="/digipadhai/assets/css/style.css">
</head>
<body>
<main class="container login-wrap">
    <h1>Enroll All Students</h1>
    <div class="card">
        <p class="muted">Puts every student into every course.</p>
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <p><a class="btn" href="/digipadhai/login.php">Go to Login</a></p>
        <?php else: ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="post"><button class="btn" type="submit">Enroll Everyone</button></form>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
