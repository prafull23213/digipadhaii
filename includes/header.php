<?php
require_once __DIR__ . '/auth.php';
$app_name = "Digipadhai";
$logged_in = isset($_SESSION['user_id']);
$role = $logged_in ? ($_SESSION['role'] ?? '') : '';
$body_class = $body_class ?? '';
$page_full_width = !empty($page_full_width);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - ' : ''; ?><?php echo $app_name; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Sora:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/digipadhai/assets/css/style.css">
</head>
<body class="<?php echo htmlspecialchars($body_class); ?>">
<header class="topbar">
    <div class="brand"><a href="/digipadhai/index.php"><?php echo $app_name; ?></a></div>
    <nav class="nav">
        <a href="/digipadhai/index.php">Marketplace</a>
        <?php if ($logged_in): ?>
            <a href="/digipadhai/dashboard.php">Dashboard</a>
            <?php if ($role === 'admin'): ?>
                <a href="/digipadhai/admin/users.php">Users</a>
                <a href="/digipadhai/admin/courses.php">All Courses</a>
                <a href="/digipadhai/admin/payments.php">Payments</a>
                <a href="/digipadhai/practice_papers.php">Practice Papers</a>
            <?php elseif ($role === 'teacher'): ?>
                <a href="/digipadhai/teacher/courses.php">My Courses</a>
                <a href="/digipadhai/teacher/earnings.php">Earnings</a>
                <a href="/digipadhai/practice_papers.php">Practice Papers</a>
            <?php else: ?>
                <a href="/digipadhai/student/courses.php">Browse</a>
                <a href="/digipadhai/student/my_courses.php">My Learning</a>
                <a href="/digipadhai/student/grades.php">My Grades</a>
                <a href="/digipadhai/practice_papers.php">Practice Papers</a>
            <?php endif; ?>
            <span class="user-chip"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a class="btn btn-small btn-ghost" href="/digipadhai/logout.php">Logout</a>
        <?php else: ?>
            <a href="/digipadhai/login.php">Login</a>
            <a class="btn btn-small" href="/digipadhai/register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
<?php if (!$page_full_width): ?>
<main class="container">
<?php else: ?>
<main class="page-shell">
<?php endif; ?>
