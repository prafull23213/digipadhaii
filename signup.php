<?php
require_once __DIR__ . '/includes/auth.php';

// Already logged in? Go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: /digipadhai/dashboard.php");
    exit;
}

require_once __DIR__ . '/config/db.php';

$error = "";
$success = "";
$role_pref = $_GET["role"] ?? "student";
if (!in_array($role_pref, ["admin", "teacher", "student"], true)) {
    $role_pref = "student";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";
    $role = $_POST["role"] ?? "student";

    if ($name === "" || $email === "" || $password === "") {
        $error = "Please fill all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (!in_array($role, ["admin", "teacher", "student"], true)) {
        $error = "Please select a valid role.";
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            // Students need admin approval; staff accounts are active immediately
            $status = ($role === "student") ? "pending" : "active";
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hash, $role, $status]);
            } catch (PDOException $e) {
                // Fallback if upgrade.php has not been run yet
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hash, $role]);
                $status = "active";
            }
            if ($status === "pending") {
                $success = "Registration submitted. Wait for admin approval before logging in.";
            } else {
                $success = "Account created! You can now login as " . $role . ".";
            }
        } catch (PDOException $e) {
            $error = "This email is already registered. Try logging in.";
        }
    }
}

$page_title = "Sign Up";
$body_class = "page-auth";
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-panel">
        <p class="auth-brand">Digipadhai</p>
        <h1>Sign Up</h1>
        <p class="muted">Create an account as Admin, Teacher, or Student.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <p><a class="btn btn-block" href="/digipadhai/login.php">Go to Login</a></p>
        <?php else: ?>
        <form method="post" class="needs-validate">
            <div class="form-group">
                <label for="role">Sign up as</label>
                <select id="role" name="role" required>
                    <option value="student" <?php echo $role_pref === "student" ? "selected" : ""; ?>>Student</option>
                    <option value="teacher" <?php echo $role_pref === "teacher" ? "selected" : ""; ?>>Teacher</option>
                    <option value="admin" <?php echo $role_pref === "admin" ? "selected" : ""; ?>>Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="6" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
            </div>
            <button class="btn btn-block" type="submit">Create Account</button>
        </form>
        <?php endif; ?>

        <p class="auth-switch">Already have an account? <a href="/digipadhai/login.php">Login</a></p>
        <p class="login-hint"><a href="/digipadhai/index.php">&larr; Back to home</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
