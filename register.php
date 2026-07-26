<?php
require_once __DIR__ . '/includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: /digipadhai/dashboard.php");
    exit;
}

require_once __DIR__ . '/config/db.php';

$error = "";
$as = ($_GET["as"] ?? $_POST["role"] ?? "student") === "teacher" ? "teacher" : "student";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm"] ?? "";
    $role = ($_POST["role"] ?? "student") === "teacher" ? "teacher" : "student";
    $as = $role;

    if ($name === "" || $email === "" || $password === "") {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$name, $email, $hash, $role]);
            header("Location: /digipadhai/login.php?registered=1");
            exit;
        } catch (PDOException $e) {
            $error = "Could not register. Email may already exist.";
        }
    }
}

$page_title = "Register";
require_once __DIR__ . '/includes/header.php';
?>

<div class="login-wrap">
    <h1>Join Digipadhai</h1>
    <div class="card">
        <p class="muted">Register as a student to buy courses, or as a teacher to sell courses. Admin approval is required before login.</p>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post" class="needs-validate">
            <div class="form-group">
                <label>I want to</label>
                <select name="role">
                    <option value="student" <?php echo $as === "student" ? "selected" : ""; ?>>Learn (Student)</option>
                    <option value="teacher" <?php echo $as === "teacher" ? "selected" : ""; ?>>Teach (Teacher)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="name">Full name</label>
                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST["name"] ?? ""); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm">Confirm password</label>
                <input type="password" id="confirm" name="confirm" required minlength="6">
            </div>
            <button class="btn" type="submit">Register</button>
        </form>
        <p class="login-hint"><a href="/digipadhai/login.php">Back to login</a> · <a href="/digipadhai/index.php">Marketplace</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
