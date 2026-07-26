<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/db.php';

$page_title = "Practice Question Papers";
$role = current_role();
$uid = current_user_id();
$message = "";
$error = "";
$can_manage = in_array($role, ["admin", "teacher"], true);
$edit_row = null;
$subject_filter = trim($_GET["subject"] ?? "");

if ($can_manage && isset($_GET["edit"])) {
    $eid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT * FROM practice_papers WHERE id = ?" . ($role === "teacher" ? " AND uploaded_by = ?" : ""));
    if ($role === "teacher") {
        $stmt->execute([$eid, $uid]);
    } else {
        $stmt->execute([$eid]);
    }
    $edit_row = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($can_manage && $_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $subject = trim($_POST["subject"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $link_url = trim($_POST["link_url"] ?? "");

    if ($subject === "" || $title === "") {
        $error = "Subject and title are required.";
    } else {
        $file_path = null;
        $upload_ok = true;

        if (!empty($_FILES["paper_file"]["name"])) {
            $allowed = ["pdf", "doc", "docx", "txt", "zip", "png", "jpg", "jpeg"];
            $ext = strtolower(pathinfo($_FILES["paper_file"]["name"], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = "File type not allowed.";
                $upload_ok = false;
            } elseif ($_FILES["paper_file"]["size"] > 8 * 1024 * 1024) {
                $error = "File too large (max 8MB).";
                $upload_ok = false;
            } else {
                @mkdir(__DIR__ . "/uploads/practice", 0777, true);
                $new_name = "paper_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
                $dest = __DIR__ . "/uploads/practice/" . $new_name;
                if (move_uploaded_file($_FILES["paper_file"]["tmp_name"], $dest)) {
                    $file_path = "uploads/practice/" . $new_name;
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
                    $stmt = $pdo->prepare("INSERT INTO practice_papers (subject, title, description, file_path, link_url, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$subject, $title, $description, $file_path, $link_url !== "" ? $link_url : null, $uid]);
                    $message = "Practice paper added.";
                }
            }
            if ($action === "edit") {
                $pid = (int)($_POST["id"] ?? 0);
                $stmt = $pdo->prepare("SELECT * FROM practice_papers WHERE id = ?" . ($role === "teacher" ? " AND uploaded_by = ?" : ""));
                if ($role === "teacher") {
                    $stmt->execute([$pid, $uid]);
                } else {
                    $stmt->execute([$pid]);
                }
                $old = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($old) {
                    $keep = $old["file_path"];
                    if ($file_path !== null) {
                        if (!empty($old["file_path"])) {
                            $full = __DIR__ . "/" . $old["file_path"];
                            if (is_file($full)) unlink($full);
                        }
                        $keep = $file_path;
                    }
                    $final_link = $link_url !== "" ? $link_url : null;
                    if ($keep === null && $final_link === null) {
                        $error = "Provide a file or a link.";
                    } else {
                        $upd = $pdo->prepare("UPDATE practice_papers SET subject=?, title=?, description=?, file_path=?, link_url=? WHERE id=?");
                        $upd->execute([$subject, $title, $description, $keep, $final_link, $pid]);
                        $message = "Practice paper updated.";
                        $edit_row = null;
                    }
                }
            }
        }
    }
}

if ($can_manage && isset($_GET["delete"])) {
    $pid = (int)$_GET["delete"];
    $stmt = $pdo->prepare("SELECT * FROM practice_papers WHERE id = ?" . ($role === "teacher" ? " AND uploaded_by = ?" : ""));
    if ($role === "teacher") {
        $stmt->execute([$pid, $uid]);
    } else {
        $stmt->execute([$pid]);
    }
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        if (!empty($row["file_path"])) {
            $full = __DIR__ . "/" . $row["file_path"];
            if (is_file($full)) unlink($full);
        }
        $del = $pdo->prepare("DELETE FROM practice_papers WHERE id = ?");
        $del->execute([$pid]);
        $message = "Practice paper deleted.";
    }
}

$subjects = $pdo->query("SELECT DISTINCT subject FROM practice_papers ORDER BY subject ASC")->fetchAll(PDO::FETCH_COLUMN);

if ($subject_filter !== "") {
    $stmt = $pdo->prepare("SELECT p.*, u.name AS uploader FROM practice_papers p JOIN users u ON u.id = p.uploaded_by WHERE p.subject = ? ORDER BY p.created_at DESC");
    $stmt->execute([$subject_filter]);
} else {
    $stmt = $pdo->query("SELECT p.*, u.name AS uploader FROM practice_papers p JOIN users u ON u.id = p.uploaded_by ORDER BY p.subject ASC, p.created_at DESC");
}
$papers = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';
?>

<h1>Practice Question Papers</h1>
<p class="muted">Browse practice papers by subject. Teachers and admins can upload new sets.</p>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<div class="card">
    <form method="get" class="actions" style="align-items:flex-end;">
        <div class="form-group" style="margin:0; min-width:220px;">
            <label>Filter by subject</label>
            <select name="subject" onchange="this.form.submit()">
                <option value="">All subjects</option>
                <?php foreach ($subjects as $sub): ?>
                <option value="<?php echo htmlspecialchars($sub); ?>" <?php echo $subject_filter === $sub ? "selected" : ""; ?>>
                    <?php echo htmlspecialchars($sub); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($subject_filter !== ""): ?>
        <a class="btn btn-secondary btn-small" href="/digipadhai/practice_papers.php">Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($can_manage && $edit_row): ?>
<div class="card">
    <h2>Edit Paper</h2>
    <form method="post" enctype="multipart/form-data" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_row["id"]; ?>">
        <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" required value="<?php echo htmlspecialchars($edit_row["subject"]); ?>" list="subject-list">
        </div>
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required value="<?php echo htmlspecialchars($edit_row["title"]); ?>">
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?php echo htmlspecialchars($edit_row["description"] ?? ""); ?></textarea>
        </div>
        <div class="form-group">
            <label>Replace file (optional)</label>
            <input type="file" name="paper_file">
        </div>
        <div class="form-group">
            <label>Or link</label>
            <input type="url" name="link_url" value="<?php echo htmlspecialchars($edit_row["link_url"] ?? ""); ?>">
        </div>
        <button class="btn" type="submit">Save</button>
        <a class="btn btn-secondary" href="/digipadhai/practice_papers.php">Cancel</a>
    </form>
</div>
<?php endif; ?>

<?php if ($can_manage): ?>
<div class="card">
    <h2>Add Practice Paper</h2>
    <form method="post" enctype="multipart/form-data" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" required list="subject-list" placeholder="e.g. Mathematics, Web Development">
            <datalist id="subject-list">
                <?php foreach ($subjects as $sub): ?>
                <option value="<?php echo htmlspecialchars($sub); ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="form-group">
            <label>Title</label>
            <input type="text" name="title" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"></textarea>
        </div>
        <div class="form-group">
            <label>Upload file (optional)</label>
            <input type="file" name="paper_file">
        </div>
        <div class="form-group">
            <label>Or external link (optional)</label>
            <input type="url" name="link_url" placeholder="https://...">
        </div>
        <button class="btn" type="submit">Add Paper</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Papers<?php echo $subject_filter !== "" ? ": " . htmlspecialchars($subject_filter) : ""; ?></h2>
    <table>
        <tr>
            <th>Subject</th>
            <th>Title</th>
            <th>Resource</th>
            <th>Uploaded by</th>
            <?php if ($can_manage): ?><th>Actions</th><?php endif; ?>
        </tr>
        <?php foreach ($papers as $p): ?>
        <tr>
            <td><?php echo htmlspecialchars($p["subject"]); ?></td>
            <td>
                <strong><?php echo htmlspecialchars($p["title"]); ?></strong>
                <?php if (!empty($p["description"])): ?>
                <br><span class="muted"><?php echo htmlspecialchars($p["description"]); ?></span>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($p["file_path"])): ?>
                    <a href="/digipadhai/download.php?type=paper&id=<?php echo (int)$p["id"]; ?>">Download</a>
                <?php endif; ?>
                <?php if (!empty($p["link_url"])): ?>
                    <?php if (!empty($p["file_path"])) echo " | "; ?>
                    <a href="<?php echo htmlspecialchars($p["link_url"]); ?>" target="_blank">Open link</a>
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($p["uploader"]); ?></td>
            <?php if ($can_manage): ?>
            <td class="actions">
                <?php if ($role === "admin" || (int)$p["uploaded_by"] === (int)$uid): ?>
                <a class="btn btn-small btn-secondary" href="/digipadhai/practice_papers.php?edit=<?php echo (int)$p["id"]; ?><?php echo $subject_filter !== "" ? "&subject=" . urlencode($subject_filter) : ""; ?>">Edit</a>
                <a class="btn btn-small btn-danger" data-confirm="Delete this paper?"
                   href="/digipadhai/practice_papers.php?delete=<?php echo (int)$p["id"]; ?>">Delete</a>
                <?php else: ?>
                <span class="muted">—</span>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if (count($papers) === 0): ?>
        <tr><td colspan="<?php echo $can_manage ? 5 : 4; ?>">No practice papers yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
