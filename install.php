<?php
/**
 * One-time setup page.
 * Open in browser: http://localhost/digipadhai/install.php
 * Creates tables + demo users with hashed passwords.
 */
session_start();

$host = "localhost";
$dbname = "digipadhai";
$username = "root";
$password = "";

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS digipadhai");
        $pdo->exec("USE digipadhai");

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin', 'teacher', 'student') NOT NULL,
            status ENUM('pending', 'active', 'rejected') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            teacher_id INT NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0,
            category VARCHAR(100) NOT NULL DEFAULT 'General',
            level VARCHAR(50) NOT NULL DEFAULT 'All levels',
            preview_text TEXT,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS enrollments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            student_id INT NOT NULL,
            enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_enroll (course_id, student_id),
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS materials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            file_path VARCHAR(255) DEFAULT NULL,
            link_url VARCHAR(255) DEFAULT NULL,
            is_preview TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            title VARCHAR(150) NOT NULL,
            description TEXT,
            due_date DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            marks DECIMAL(5,2) DEFAULT NULL,
            feedback TEXT DEFAULT NULL,
            is_late TINYINT(1) NOT NULL DEFAULT 0,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_submission (assignment_id, student_id),
            FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        )");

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

        @mkdir(__DIR__ . "/uploads/materials", 0777, true);
        @mkdir(__DIR__ . "/uploads/submissions", 0777, true);
        @mkdir(__DIR__ . "/uploads/practice", 0777, true);

        $count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        if ($count == 0) {
            $adminHash = password_hash("admin123", PASSWORD_DEFAULT);
            $teacherHash = password_hash("teacher123", PASSWORD_DEFAULT);
            $studentHash = password_hash("student123", PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')");
            $stmt->execute(["System Admin", "admin@lms.test", $adminHash, "admin"]);
            $stmt->execute(["Rita Teacher", "teacher@lms.test", $teacherHash, "teacher"]);
            $stmt->execute(["Ram Student", "student@lms.test", $studentHash, "student"]);

            $pdo->exec("INSERT INTO courses (title, description, teacher_id, price, category, level, preview_text, is_published) VALUES
                ('Web Development Basics', 'Learn HTML, CSS, JavaScript and PHP for beginners.', 2, 499, 'Web Development', 'Beginner', 'Free preview: HTML introduction lesson included.', 1),
                ('Database Fundamentals', 'Introduction to MySQL and relational databases.', 2, 299, 'Database', 'Beginner', 'Preview covers tables and primary keys.', 1),
                ('SEE Science Crash Course', 'Revision course for SEE Science — free starter pack.', 2, 0, 'SEE', 'All levels', 'Fully free course to try Digipadhai learning.', 1)");

            $pdo->exec("INSERT INTO enrollments (course_id, student_id) VALUES (1, 3)");

            $pdo->exec("INSERT INTO materials (course_id, title, link_url, is_preview) VALUES
                (1, 'HTML Notes (Free Preview)', 'https://developer.mozilla.org/en-US/docs/Web/HTML', 1),
                (1, 'CSS Flexbox Guide', 'https://css-tricks.com/snippets/css/a-guide-to-flexbox/', 0),
                (3, 'SEE Science Tips', 'https://www.doe.gov.np/', 1)");

            $pdo->exec("INSERT INTO assignments (course_id, title, description, due_date) VALUES
                (1, 'Create a Login Page', 'Build a simple HTML/CSS login form.', DATE_ADD(NOW(), INTERVAL 7 DAY))");

            $pdo->exec("INSERT INTO announcements (course_id, title, body, created_by) VALUES
                (1, 'Welcome', 'Welcome to Web Development Basics. Check materials and assignments regularly.', 2)");

            $pdo->exec("INSERT INTO practice_papers (subject, title, description, link_url, uploaded_by) VALUES
                ('Web Development', 'HTML Practice Set 1', 'Sample practice questions for HTML basics.', 'https://developer.mozilla.org/en-US/docs/Learn/HTML', 2),
                ('Database', 'MySQL MCQ Practice', 'Practice questions on SQL queries and normalization.', NULL, 2)");
        }

        $message = "Install complete! Demo logins are ready. You can delete install.php after setup.";
    } catch (PDOException $e) {
        $error = "Install failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install Digipadhai</title>
    <link rel="stylesheet" href="/digipadhai/assets/css/style.css">
</head>
<body>
<main class="container login-wrap">
    <h1>Install Digipadhai</h1>
    <div class="card">
        <p class="muted">This creates the MySQL database, tables, and demo users. Start Apache + MySQL in XAMPP first.</p>
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <p><a class="btn" href="/digipadhai/login.php">Go to Login</a></p>
            <div class="login-hint">
                <strong>Demo accounts:</strong><br>
                Admin: admin@lms.test / admin123<br>
                Teacher: teacher@lms.test / teacher123<br>
                Student: student@lms.test / student123
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post">
                <button class="btn" type="submit">Run Install</button>
            </form>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
