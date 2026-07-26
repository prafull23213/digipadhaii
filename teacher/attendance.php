<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$course_id = (int)($_GET["course_id"] ?? 0);
$message = "";
$error = "";
$date = $_GET["date"] ?? date("Y-m-d");

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $date = $_POST["attendance_date"] ?? date("Y-m-d");
    $statuses = $_POST["status"] ?? [];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $error = "Invalid date.";
    } else {
        $upsert = $pdo->prepare("INSERT INTO attendance (course_id, student_id, attendance_date, status, marked_by)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = VALUES(marked_by), marked_at = NOW()");
        $count = 0;
        foreach ($statuses as $sid => $status) {
            if (!in_array($status, ["present", "absent"], true)) continue;
            $upsert->execute([$course_id, (int)$sid, $date, $status, $teacher_id]);
            $count++;
        }
        $message = "Attendance saved for $count student(s).";
    }
}

$stmt = $pdo->prepare("SELECT u.id, u.name, u.email,
    (SELECT a.status FROM attendance a WHERE a.course_id = ? AND a.student_id = u.id AND a.attendance_date = ?) AS today_status
    FROM users u
    JOIN enrollments e ON e.student_id = u.id
    WHERE e.course_id = ?
    ORDER BY u.name ASC");
$stmt->execute([$course_id, $date, $course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT attendance_date, status, COUNT(*) AS cnt
    FROM attendance WHERE course_id = ?
    GROUP BY attendance_date, status
    ORDER BY attendance_date DESC LIMIT 30");
$stmt->execute([$course_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Attendance";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Attendance: <?php echo htmlspecialchars($course["title"]); ?></h1>
<p><a href="/digipadhai/teacher/courses.php">&larr; Back to courses</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <h2>Mark Attendance</h2>
    <form method="get" style="margin-bottom:16px;">
        <input type="hidden" name="course_id" value="<?php echo $course_id; ?>">
        <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" value="<?php echo htmlspecialchars($date); ?>" onchange="this.form.submit()">
        </div>
    </form>

    <?php if (count($students) === 0): ?>
        <p class="muted">No enrolled students.</p>
    <?php else: ?>
    <form method="post">
        <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($date); ?>">
        <table>
            <tr><th>Student</th><th>Email</th><th>Status</th></tr>
            <?php foreach ($students as $s): ?>
            <tr>
                <td><?php echo htmlspecialchars($s["name"]); ?></td>
                <td><?php echo htmlspecialchars($s["email"]); ?></td>
                <td>
                    <?php $cur = $s["today_status"] ?? "present"; ?>
                    <label><input type="radio" name="status[<?php echo (int)$s["id"]; ?>]" value="present" <?php echo $cur === "present" ? "checked" : ""; ?>> Present</label>
                    &nbsp;
                    <label><input type="radio" name="status[<?php echo (int)$s["id"]; ?>]" value="absent" <?php echo $cur === "absent" ? "checked" : ""; ?>> Absent</label>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <button class="btn" type="submit">Save Attendance</button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Recent Summary</h2>
    <table>
        <tr><th>Date</th><th>Status</th><th>Count</th></tr>
        <?php foreach ($history as $h): ?>
        <tr>
            <td><?php echo htmlspecialchars($h["attendance_date"]); ?></td>
            <td><?php echo htmlspecialchars($h["status"]); ?></td>
            <td><?php echo (int)$h["cnt"]; ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($history) === 0): ?>
        <tr><td colspan="3">No attendance records yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
