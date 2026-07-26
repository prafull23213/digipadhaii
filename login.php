<?php
require_once __DIR__ . '/includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: /digipadhai/dashboard.php");
    exit;
}

require_once __DIR__ . '/config/db.php';

$error = "";
$success = "";

if (isset($_GET["registered"])) {
    $success = "Registration submitted. Wait for admin approval before logging in.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, status FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["password_hash"])) {
        $status = $user["status"] ?? "active";
        if ($status === "pending") {
            $error = "Your account is waiting for admin approval.";
        } elseif ($status === "rejected") {
            $error = "Your registration was rejected. Contact the admin.";
        } else {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["name"] = $user["name"];
            $_SESSION["email"] = $user["email"];
            $_SESSION["role"] = $user["role"];
            header("Location: /digipadhai/dashboard.php");
            exit;
        }
    } else {
        $error = "Invalid email or password.";
    }
}

$page_title = "Login";
require_once __DIR__ . '/includes/header.php';
?>

<div class="login-wrap animate-in">
    <h1>Welcome back</h1>
    <p class="muted auth-lead">Sign in to continue learning on Digipadhai.</p>
    <div class="card">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post" class="needs-validate">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button class="btn btn-lg" type="submit" style="width:100%;">Login</button>
        </form>
        <p class="login-hint">
            New here? <a href="/digipadhai/register.php">Create student account</a>
            or <a href="/digipadhai/register.php?as=teacher">teach with us</a><br>
            <a href="/digipadhai/index.php">Browse marketplace</a>
        </p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
