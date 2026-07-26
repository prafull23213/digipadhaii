<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('student');
require_once __DIR__ . '/../config/db.php';

$student_id = current_user_id();
$assignment_id = (int)($_GET["assignment_id"] ?? 0);
$message = "";
$error = "";

$stmt = $pdo->prepare("SELECT a.*, c.title AS course_title, c.id AS course_id
    FROM assignments a
    JOIN courses c ON c.id = a.course_id
    JOIN enrollments e ON e.course_id = c.id AND e.student_id = ?
    WHERE a.id = ?");
$stmt->execute([$student_id, $assignment_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    header("Location: /digipadhai/student/my_courses.php");
    exit;
}

$past_due = strtotime($assignment["due_date"]) < time();

$stmt = $pdo->prepare("SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ?");
$stmt->execute([$assignment_id, $student_id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

// Block new/updated submissions after due date if already graded; otherwise allow but mark late
$locked = $past_due && $existing && $existing["marks"] !== null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($locked) {
        $error = "This assignment is past due and already graded. Submissions are locked.";
    } elseif (empty($_FILES["work_file"]["name"])) {
        $error = "Please choose a file to upload.";
    } else {
        $allowed = ["pdf", "doc", "docx", "txt", "zip", "png", "jpg", "jpeg"];
        $ext = strtolower(pathinfo($_FILES["work_file"]["name"], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $error = "File type not allowed.";
        } elseif ($_FILES["work_file"]["size"] > 5 * 1024 * 1024) {
            $error = "File too large (max 5MB).";
        } else {
            $new_name = "sub_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
            $dest = __DIR__ . "/../uploads/submissions/" . $new_name;
            if (move_uploaded_file($_FILES["work_file"]["tmp_name"], $dest)) {
                $file_path = "uploads/submissions/" . $new_name;
                $is_late = $past_due ? 1 : 0;

                if ($existing) {
                    $old = __DIR__ . "/../" . $existing["file_path"];
                    if (is_file($old)) unlink($old);
                    $stmt = $pdo->prepare("UPDATE submissions SET file_path = ?, submitted_at = NOW(), marks = NULL, feedback = NULL, is_late = ?
                        WHERE id = ?");
                    $stmt->execute([$file_path, $is_late, $existing["id"]]);
                    $message = $is_late ? "Late submission updated." : "Submission updated.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, file_path, is_late) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$assignment_id, $student_id, $file_path, $is_late]);
                    $message = $is_late ? "Submitted late (flagged for teacher)." : "Submitted successfully.";
                }

                $stmt = $pdo->prepare("SELECT * FROM submissions WHERE assignment_id = ? AND student_id = ?");
                $stmt->execute([$assignment_id, $student_id]);
                $existing = $stmt->fetch(PDO::FETCH_ASSOC);
                $locked = $past_due && $existing && $existing["marks"] !== null;
            } else {
                $error = "Upload failed.";
            }
        }
    }
}

$page_title = "Submit Assignment";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Submit: <?php echo htmlspecialchars($assignment["title"]); ?></h1>
<p class="muted">Course: <?php echo htmlspecialchars($assignment["course_title"]); ?> | Due: <?php echo htmlspecialchars($assignment["due_date"]); ?></p>
<?php if ($past_due): ?>
<div class="alert alert-info">Deadline has passed. New submissions will be marked <strong>late</strong>.</div>
<?php endif; ?>
<p><?php echo nl2br(htmlspecialchars($assignment["description"])); ?></p>
<p><a href="/digipadhai/student/course_view.php?id=<?php echo (int)$assignment["course_id"]; ?>">&larr; Back to course</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <?php if ($existing): ?>
        <p>Current file: <a href="/digipadhai/download.php?type=submission&id=<?php echo (int)$existing["id"]; ?>">Download</a>
            <?php if (!empty($existing["is_late"])): ?> <span class="badge badge-late">Late</span><?php endif; ?>
        </p>
        <?php if ($existing["marks"] !== null): ?>
            <p><strong>Marks:</strong> <?php echo htmlspecialchars($existing["marks"]); ?></p>
            <p><strong>Feedback:</strong> <?php echo nl2br(htmlspecialchars($existing["feedback"] ?? "")); ?></p>
        <?php else: ?>
            <p class="muted">Not graded yet.</p>
        <?php endif; ?>
        <?php if (!$locked): ?>
        <hr style="margin:16px 0;border:none;border-top:1px solid #d5dde5;">
        <p>Upload a new file to replace your submission:</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($locked): ?>
        <div class="alert alert-error">Submissions are locked because this work is past due and already graded.</div>
    <?php else: ?>
    <form method="post" enctype="multipart/form-data" class="needs-validate">
        <div class="form-group">
            <label>Your work file</label>
            <input type="file" name="work_file" required>
        </div>
        <button class="btn" type="submit"><?php echo $existing ? "Update Submission" : "Submit"; ?></button>
    </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
