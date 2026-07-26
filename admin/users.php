<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/db.php';

$page_title = "Manage Users";
$message = "";
$error = "";
$edit_user = null;

if (isset($_GET["edit"])) {
    $eid = (int)$_GET["edit"];
    $stmt = $pdo->prepare("SELECT id, name, email, role, status FROM users WHERE id = ?");
    $stmt->execute([$eid]);
    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "add") {
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $role = $_POST["role"] ?? "student";

        if ($name === "" || $email === "" || $password === "") {
            $error = "All fields are required.";
        } elseif (!in_array($role, ["admin", "teacher", "student"])) {
            $error = "Invalid role.";
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')");
                $stmt->execute([$name, $email, $hash, $role]);
                $message = "User added successfully.";
            } catch (PDOException $e) {
                $error = "Could not add user. Email may already exist.";
            }
        }
    }

    if ($action === "edit") {
        $id = (int)($_POST["id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $role = $_POST["role"] ?? "student";
        $status = $_POST["status"] ?? "active";
        $password = $_POST["password"] ?? "";

        if ($name === "" || $email === "") {
            $error = "Name and email are required.";
        } elseif (!in_array($role, ["admin", "teacher", "student"], true)) {
            $error = "Invalid role.";
        } elseif (!in_array($status, ["pending", "active", "rejected"], true)) {
            $error = "Invalid status.";
        } else {
            try {
                if ($password !== "") {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ?, password_hash = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $status, $hash, $id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?");
                    $stmt->execute([$name, $email, $role, $status, $id]);
                }
                $message = "User updated.";
                $edit_user = null;
            } catch (PDOException $e) {
                $error = "Could not update user. Email may already exist.";
            }
        }
    }

    if ($action === "approve") {
        $id = (int)($_POST["id"] ?? 0);
        $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $message = "User approved.";
    }

    if ($action === "reject") {
        $id = (int)($_POST["id"] ?? 0);
        $stmt = $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $message = "User rejected.";
    }
}

if (isset($_GET["delete"])) {
    $id = (int)$_GET["delete"];
    if ($id === (int)$_SESSION["user_id"]) {
        $error = "You cannot delete your own account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $message = "User deleted.";
    }
}

$pending = $pdo->query("SELECT id, name, email, created_at FROM users WHERE status = 'pending' ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
$users = $pdo->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Manage Users</h1>

<?php if ($message): ?><div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

<?php if (count($pending) > 0): ?>
<div class="card">
    <h2>Pending Approvals (<?php echo count($pending); ?>)</h2>
    <table>
        <tr><th>Name</th><th>Email</th><th>Registered</th><th>Action</th></tr>
        <?php foreach ($pending as $p): ?>
        <tr>
            <td><?php echo htmlspecialchars($p["name"]); ?></td>
            <td><?php echo htmlspecialchars($p["email"]); ?></td>
            <td><?php echo htmlspecialchars($p["created_at"]); ?></td>
            <td class="actions">
                <form method="post" style="display:inline;">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="id" value="<?php echo (int)$p["id"]; ?>">
                    <button class="btn btn-small" type="submit">Approve</button>
                </form>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="id" value="<?php echo (int)$p["id"]; ?>">
                    <button class="btn btn-small btn-danger" type="submit">Reject</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<?php if ($edit_user): ?>
<div class="card">
    <h2>Edit User #<?php echo (int)$edit_user["id"]; ?></h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="id" value="<?php echo (int)$edit_user["id"]; ?>">
        <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" required value="<?php echo htmlspecialchars($edit_user["name"]); ?>">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required value="<?php echo htmlspecialchars($edit_user["email"]); ?>">
        </div>
        <div class="form-group">
            <label>Role</label>
            <select name="role" required>
                <?php foreach (["student", "teacher", "admin"] as $r): ?>
                <option value="<?php echo $r; ?>" <?php echo $edit_user["role"] === $r ? "selected" : ""; ?>><?php echo ucfirst($r); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" required>
                <?php foreach (["active", "pending", "rejected"] as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo ($edit_user["status"] ?? "active") === $s ? "selected" : ""; ?>><?php echo ucfirst($s); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>New password (leave blank to keep)</label>
            <input type="password" name="password">
        </div>
        <button class="btn" type="submit">Save Changes</button>
        <a class="btn btn-secondary" href="/digipadhai/admin/users.php">Cancel</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Add User</h2>
    <form method="post" class="needs-validate">
        <input type="hidden" name="action" value="add">
        <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Role</label>
            <select name="role" required>
                <option value="student">Student</option>
                <option value="teacher">Teacher</option>
                <option value="admin">Admin</option>
            </select>
        </div>
        <button class="btn" type="submit">Add User</button>
    </form>
</div>

<div class="card">
    <h2>All Users</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><?php echo (int)$u["id"]; ?></td>
            <td><?php echo htmlspecialchars($u["name"]); ?></td>
            <td><?php echo htmlspecialchars($u["email"]); ?></td>
            <td><?php echo htmlspecialchars($u["role"]); ?></td>
            <td><?php echo htmlspecialchars($u["status"] ?? "active"); ?></td>
            <td class="actions">
                <a class="btn btn-small btn-secondary" href="/digipadhai/admin/users.php?edit=<?php echo (int)$u["id"]; ?>">Edit</a>
                <?php if ((int)$u["id"] !== (int)$_SESSION["user_id"]): ?>
                <a class="btn btn-small btn-danger" data-confirm="Delete this user?"
                   href="/digipadhai/admin/users.php?delete=<?php echo (int)$u["id"]; ?>">Delete</a>
                <?php else: ?>
                <span class="muted">You</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
