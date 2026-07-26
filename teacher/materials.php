<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';

$teacher_id = current_user_id();
$course_id = (int)($_GET["course_id"] ?? 0);
$message = "";
$error = "";
$edit_mat = null;

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
$stmt->execute([$course_id, $teacher_id]);
$course = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$course) {
    header("Location: /digipadhai/teacher/courses.php");
    exit;
}

if (isset($_GET["edit"])) {
    $mid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT m.* FROM materials m
        JOIN courses c ON c.id = m.course_id
        WHERE m.id = ? AND c.teacher_id = ? AND m.course_id = ?");
    $stmt->execute([$mid, $teacher_id, $course_id]);
    $edit_mat = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $link_url = trim($_POST["link_url"] ?? "");
    $is_preview = isset($_POST["is_preview"]) ? 1 : 0;

    if ($action === "add" || $action === "edit") {
        if ($title === "") {
            $error = "Title is required.";
        } else {
            $file_path = null;
            $upload_ok = true;

            if (!empty($_FILES["material_file"]["name"])) {
                $allowed = ["pdf", "doc", "docx", "ppt", "pptx", "txt", "png", "jpg", "jpeg"];
                $ext = strtolower(pathinfo($_FILES["material_file"]["name"], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) {
                    $error = "File type not allowed.";
                    $upload_ok = false;
                } elseif ($_FILES["material_file"]["size"] > 5 * 1024 * 1024) {
                    $error = "File too large (max 5MB).";
                    $upload_ok = false;
                } else {
                    $new_name = "mat_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
                    $dest = __DIR__ . "/../uploads/materials/" . $new_name;
                    if (move_uploaded_file($_FILES["material_file"]["tmp_name"], $dest)) {
                        $file_path = "uploads/materials/" . $new_name;
                    } else {
                        $error = "Upload failed.";
                        $upload_ok = false;
                    }
                }
            }

            if ($upload_ok && $error === "") {
                if ($action === "add") {
                    if ($file_path === null && $link_url === "") {
                        $error = "Provide a file or a link.";
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO materials (course_id, title, file_path, link_url, is_preview) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$course_id, $title, $file_path, $link_url !== "" ? $link_url : null, $is_preview]);
                        $message = "Material added.";
                    }
                } else {
                    $mid = (int)($_POST["id"] ?? 0);
                    $stmt = $pdo->prepare("SELECT m.* FROM materials m JOIN courses c ON c.id = m.course_id WHERE m.id = ? AND c.teacher_id = ?");
                    $stmt->execute([$mid, $teacher_id]);
                    $old = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($old) {
                        $keep_path = $old["file_path"];
                        if ($file_path !== null) {
                            if (!empty($old["file_path"])) {
                                $full = __DIR__ . "/../" . $old["file_path"];
                                if (is_file($full)) unlink($full);
                            }
                            $keep_path = $file_path;
                        }
                        $final_link = $link_url !== "" ? $link_url : null;
                        if ($keep_path === null && $final_link === null) {
                            $error = "Provide a file or a link.";
                        } else {
                            $upd = $pdo->prepare("UPDATE materials SET title = ?, file_path = ?, link_url = ?, is_preview = ? WHERE id = ?");
                            $upd->execute([$title, $keep_path, $final_link, $is_preview, $mid]);
                            $message = "Material updated.";
                            $edit_mat = null;
                        }
                    }
                }
            }
        }
    }
}

if (isset($_GET["delete"])) {
    $mid = (int)$_GET["delete"];
    $stmt = $pdo->prepare("SELECT m.* FROM materials m
        JOIN courses c ON c.id = m.course_id
        WHERE m.id = ? AND c.teacher_id = ?");
    $stmt->execute([$mid, $teacher_id]);
    $mat = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($mat) {
        if (!empty($mat["file_path"])) {
            $full = __DIR__ . "/../" . $mat["file_path"];
            if (is_file($full)) unlink($full);
        }
        $del = $pdo->prepare("DELETE FROM materials WHERE id = ?");
        $del->execute([$mid]);
        $message = "Material deleted.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM materials WHERE course_id = ? ORDER BY id DESC");
$stmt->execute([$course_id]);
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = "Materials";
require_once __DIR__ . '/../includes/header.php';
?>

<h1>Materials: <?php echo htmlspecialchars($course["title"]); ?></h1>
<p><a href="/digipadhai/teacher/courses.php">&larr; Back to courses</a></p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if ($edit_mat): ?>
<div class="card">
    <h2>Edit Material</h2>
    <form method="post" enctype="multipart/form-data" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_mat["id"]; ?>">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($edit_mat["title"]); ?>">
        </div>
        <div class="form-group">
            <label>Replace file (optional)</label>
            <input type="file" name="material_file">
            <?php if (!empty($edit_mat["file_path"])): ?>
            <p class="muted">Current: <?php echo htmlspecialchars(basename($edit_mat["file_path"])); ?></p>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label>External link</label>
            <input type="url" name="link_url" value="<?php echo htmlspecialchars($edit_mat["link_url"] ?? ""); ?>" placeholder="https://...">
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_preview" value="1" <?php echo !empty($edit_mat["is_preview"]) ? "checked" : ""; ?>> Free preview (visible before purchase)</label>
        </div>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/teacher/materials.php?course_id=<?php echo $course_id; ?>">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Add Material</h2>
    <form method="post" enctype="multipart/form-data" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required>
        </div>
        <div class="form-group">
            <label>Upload file (optional)</label>
            <input type="file" name="material_file">
        </div>
        <div class="form-group">
            <label>Or external link (optional)</label>
            <input type="url" name="link_url" placeholder="https://...">
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_preview" value="1"> Free preview (visible before purchase)</label>
        </div>
        <button class="btn" type="submit">Add Material</button>
    </form>
</div>

<div class="card">
    <h2>Material List</h2>
    <table>
        <tr><th>Title</th><th>Preview</th><th>File / Link</th><th>Action</th></tr>
        <?php foreach ($materials as $m): ?>
        <tr>
            <td><?php echo htmlspecialchars($m["title"]); ?></td>
            <td><?php echo !empty($m["is_preview"]) ? '<span class="badge badge-ok">Yes</span>' : 'No'; ?></td>
            <td>
                <?php if (!empty($m["file_path"])): ?>
                    <a href="/digipadhai/download.php?type=material&id=<?php echo (int)$m["id"]; ?>">Download file</a>
                <?php endif; ?>
                <?php if (!empty($m["link_url"])): ?>
                    <?php if (!empty($m["file_path"])) echo "<br>"; ?>
                    <a href="<?php echo htmlspecialchars($m["link_url"]); ?>" target="_blank">Open link</a>
                <?php endif; ?>
            </td>
            <td class="actions">
                <a class="btn btn-small btn-secondary" href="/digipadhai/teacher/materials.php?course_id=<?php echo $course_id; ?>&edit=<?php echo (int)$m["id"]; ?>">Edit</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this material?"
                   href="/digipadhai/teacher/materials.php?course_id=<?php echo $course_id; ?>&delete=<?php echo (int)$m["id"]; ?>">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($materials) === 0): ?>
        <tr><td colspan="4">No materials yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
