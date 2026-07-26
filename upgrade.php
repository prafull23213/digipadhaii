<?php
/**
 * Upgrade existing Digipadhai database (LMS + marketplace tables/columns).
 * Open: http://localhost/digipadhai/upgrade.php
 */
session_start();
require_once __DIR__ . '/config/db.php';

$message = "";
$error = "";

function column_exists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $stmt->execute([$column]);
    return (bool)$stmt->fetch();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if (!column_exists($pdo, "users", "status")) {
            $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('pending','active','rejected') NOT NULL DEFAULT 'active' AFTER role");
        }

        if (!column_exists($pdo, "submissions", "is_late")) {
            $pdo->exec("ALTER TABLE submissions ADD COLUMN is_late TINYINT(1) NOT NULL DEFAULT 0 AFTER feedback");
        }

        if (!column_exists($pdo, "courses", "price")) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER teacher_id");
        }
        if (!column_exists($pdo, "courses", "category")) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN category VARCHAR(100) NOT NULL DEFAULT 'General' AFTER price");
        }
        if (!column_exists($pdo, "courses", "level")) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN level VARCHAR(50) NOT NULL DEFAULT 'All levels' AFTER category");
        }
        if (!column_exists($pdo, "courses", "preview_text")) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN preview_text TEXT NULL AFTER level");
        }
        if (!column_exists($pdo, "courses", "is_published")) {
            $pdo->exec("ALTER TABLE courses ADD COLUMN is_published TINYINT(1) NOT NULL DEFAULT 1 AFTER preview_text");
        }

        if (!column_exists($pdo, "materials", "is_preview")) {
            $pdo->exec("ALTER TABLE materials ADD COLUMN is_preview TINYINT(1) NOT NULL DEFAULT 0 AFTER link_url");
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            body TEXT NOT NULL,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS quizzes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS quiz_questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT NOT NULL,
            question_text TEXT NOT NULL,
            option_a VARCHAR(255) NOT NULL,
            option_b VARCHAR(255) NOT NULL,
            option_c VARCHAR(255) NOT NULL,
            option_d VARCHAR(255) NOT NULL,
            correct_option ENUM('A', 'B', 'C', 'D') NOT NULL,
            marks DECIMAL(5,2) NOT NULL DEFAULT 1,
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS quiz_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT NOT NULL,
            student_id INT NOT NULL,
            score DECIMAL(8,2) NOT NULL DEFAULT 0,
            total DECIMAL(8,2) NOT NULL DEFAULT 0,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_attempt (quiz_id, student_id),
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS quiz_answers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            attempt_id INT NOT NULL,
            question_id INT NOT NULL,
            selected_option ENUM('A', 'B', 'C', 'D') NOT NULL,
            is_correct TINYINT(1) NOT NULL DEFAULT 0,
            FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            student_id INT NOT NULL,
            attendance_date DATE NOT NULL,
            status ENUM('present', 'absent') NOT NULL,
            marked_by INT NOT NULL,
            marked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_attendance (course_id, student_id, attendance_date),
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS practice_papers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            subject VARCHAR(100) NOT NULL,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            file_path VARCHAR(255) DEFAULT NULL,
            link_url VARCHAR(255) DEFAULT NULL,
            uploaded_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            student_id INT NOT NULL,
            teacher_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            platform_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
            teacher_earning DECIMAL(10,2) NOT NULL DEFAULT 0,
            method VARCHAR(50) NOT NULL DEFAULT 'demo',
            status ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
            transaction_ref VARCHAR(100) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            paid_at TIMESTAMP NULL DEFAULT NULL,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS course_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            student_id INT NOT NULL,
            rating TINYINT NOT NULL,
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_review (course_id, student_id),
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS material_progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            material_id INT NOT NULL,
            student_id INT NOT NULL,
            completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_progress (material_id, student_id),
            FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        // Demo marketplace prices on existing sample courses (safe if already set)
        $pdo->exec("UPDATE courses SET price = 499, category = 'Web Development', level = 'Beginner',
            preview_text = 'Free preview lesson available. Learn HTML, CSS and JavaScript basics.'
            WHERE id = 1 AND price = 0");
        $pdo->exec("UPDATE courses SET price = 299, category = 'Database', level = 'Beginner',
            preview_text = 'Intro to tables, keys and simple SELECT queries.', is_published = 1
            WHERE id = 2 AND price = 0");
        $pdo->exec("UPDATE materials SET is_preview = 1 WHERE id = 1");

        @mkdir(__DIR__ . "/uploads/materials", 0777, true);
        @mkdir(__DIR__ . "/uploads/submissions", 0777, true);
        @mkdir(__DIR__ . "/uploads/practice", 0777, true);

        $message = "Upgrade complete. Marketplace features are ready.";
    } catch (PDOException $e) {
        $error = "Upgrade failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upgrade Digipadhai</title>
    <link rel="stylesheet" href="/digipadhai/assets/css/style.css">
</head>
<body>
<main class="container login-wrap">
    <h1>Upgrade Digipadhai</h1>
    <div class="card">
        <p class="muted">Adds marketplace fields (price, publish, payments, reviews, progress) plus earlier LMS features.</p>
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <p><a class="btn" href="/digipadhai/index.php">Open Marketplace</a>
               <a class="btn btn-secondary" href="/digipadhai/login.php">Login</a></p>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post">
                <button class="btn" type="submit">Run Upgrade</button>
            </form>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
