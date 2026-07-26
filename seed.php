<?php
/**
 * Seed sample teachers, ~20 students, and more courses.
 * Open once: http://localhost:8081/digipadhai/seed.php
 */
require_once __DIR__ . '/config/db.php';

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        $teacherPass = password_hash("teacher123", PASSWORD_DEFAULT);
        $studentPass = password_hash("student123", PASSWORD_DEFAULT);

        $teachers = [
            ["Rita Sharma", "teacher@lms.test"],
            ["Bikash Thapa", "bikash.teacher@digipadhai.test"],
            ["Sita Gurung", "sita.teacher@digipadhai.test"],
            ["Hari Poudel", "hari.teacher@digipadhai.test"],
            ["Anisha KC", "anisha.teacher@digipadhai.test"],
        ];

        $students = [
            ["Ram Student", "student@lms.test"],
            ["Aarav Shrestha", "aarav.s1@digipadhai.test"],
            ["Bina Magar", "bina.s2@digipadhai.test"],
            ["Chirag Adhikari", "chirag.s3@digipadhai.test"],
            ["Dipika Rai", "dipika.s4@digipadhai.test"],
            ["Eshan Karki", "eshan.s5@digipadhai.test"],
            ["Fulmaya Tamang", "fulmaya.s6@digipadhai.test"],
            ["Gita Bhandari", "gita.s7@digipadhai.test"],
            ["Himanshu Joshi", "himanshu.s8@digipadhai.test"],
            ["Isha Neupane", "isha.s9@digipadhai.test"],
            ["Jenish Limbu", "jenish.s10@digipadhai.test"],
            ["Kabita Dahal", "kabita.s11@digipadhai.test"],
            ["Laxman Basnet", "laxman.s12@digipadhai.test"],
            ["Manisha Pandey", "manisha.s13@digipadhai.test"],
            ["Niraj Chaudhary", "niraj.s14@digipadhai.test"],
            ["Pratima Ghimire", "pratima.s15@digipadhai.test"],
            ["Rabin Maharjan", "rabin.s16@digipadhai.test"],
            ["Sabina Khadka", "sabina.s17@digipadhai.test"],
            ["Tilak Budhathoki", "tilak.s18@digipadhai.test"],
            ["Urmila Sapkota", "urmila.s19@digipadhai.test"],
            ["Yubraj Dhakal", "yubraj.s20@digipadhai.test"],
        ];

        $insertUser = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
        $findUser = $pdo->prepare("SELECT id FROM users WHERE email = ?");

        $teacherIds = [];
        $addedTeachers = 0;
        foreach ($teachers as $t) {
            $findUser->execute([$t[1]]);
            $id = $findUser->fetchColumn();
            if ($id) {
                $teacherIds[] = (int)$id;
            } else {
                $insertUser->execute([$t[0], $t[1], $teacherPass, "teacher"]);
                $teacherIds[] = (int)$pdo->lastInsertId();
                $addedTeachers++;
            }
        }

        $studentIds = [];
        $addedStudents = 0;
        foreach ($students as $s) {
            $findUser->execute([$s[1]]);
            $id = $findUser->fetchColumn();
            if ($id) {
                $studentIds[] = (int)$id;
            } else {
                $insertUser->execute([$s[0], $s[1], $studentPass, "student"]);
                $studentIds[] = (int)$pdo->lastInsertId();
                $addedStudents++;
            }
        }

        // Ensure at least one admin exists
        $findUser->execute(["admin@lms.test"]);
        if (!$findUser->fetchColumn()) {
            $adminPass = password_hash("admin123", PASSWORD_DEFAULT);
            $insertUser->execute(["System Admin", "admin@lms.test", $adminPass, "admin"]);
        }

        $courses = [
            ["Web Development Basics", "Learn HTML, CSS, JavaScript and PHP.", 0],
            ["Database Fundamentals", "Introduction to MySQL and relational databases.", 0],
            ["Programming with C", "Basics of C programming for beginners.", 1],
            ["Data Structures", "Arrays, stacks, queues, and linked lists.", 1],
            ["Computer Networks", "OSI model, TCP/IP, and basic networking.", 2],
            ["Operating Systems", "Processes, memory, and file systems.", 2],
            ["Digital Logic", "Logic gates, Boolean algebra, and circuits.", 3],
            ["Software Engineering", "SDLC, requirements, and simple UML.", 3],
            ["Python for Beginners", "Variables, loops, functions, and files.", 4],
            ["Cyber Security Basics", "Passwords, malware awareness, and safe browsing.", 4],
            ["Mobile App Concepts", "Intro to Android app structure and UI.", 0],
            ["Cloud Computing Intro", "What is cloud, SaaS, and storage basics.", 1],
        ];

        $findCourse = $pdo->prepare("SELECT id FROM courses WHERE title = ?");
        $insertCourse = $pdo->prepare("INSERT INTO courses (title, description, teacher_id) VALUES (?, ?, ?)");
        $courseIds = [];
        $addedCourses = 0;

        foreach ($courses as $c) {
            $findCourse->execute([$c[0]]);
            $cid = $findCourse->fetchColumn();
            if ($cid) {
                $courseIds[] = (int)$cid;
            } else {
                $teacherId = $teacherIds[$c[2] % count($teacherIds)];
                $insertCourse->execute([$c[0], $c[1], $teacherId]);
                $courseIds[] = (int)$pdo->lastInsertId();
                $addedCourses++;
            }
        }

        // Enroll every student in every course
        $enroll = $pdo->prepare("INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)");
        $enrollCount = 0;
        foreach ($studentIds as $sid) {
            foreach ($courseIds as $cid) {
                $enroll->execute([$cid, $sid]);
                $enrollCount += $enroll->rowCount();
            }
        }

        // Add a material/assignment on a few courses if missing
        $matCheck = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE course_id = ?");
        $matInsert = $pdo->prepare("INSERT INTO materials (course_id, title, link_url) VALUES (?, ?, ?)");
        $asgCheck = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE course_id = ?");
        $asgInsert = $pdo->prepare("INSERT INTO assignments (course_id, title, description, due_date) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 DAY))");

        foreach (array_slice($courseIds, 0, 6) as $idx => $cid) {
            $matCheck->execute([$cid]);
            if ((int)$matCheck->fetchColumn() === 0) {
                $matInsert->execute([$cid, "Course Notes " . ($idx + 1), "https://www.w3schools.com/"]);
            }
            $asgCheck->execute([$cid]);
            if ((int)$asgCheck->fetchColumn() === 0) {
                $asgInsert->execute([$cid, "Assignment " . ($idx + 1), "Complete the practice questions for this course."]);
            }
        }

        $tTotal = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
        $sTotal = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
        $cTotal = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();

        $message = "Seed complete. Added teachers: $addedTeachers, students: $addedStudents, courses: $addedCourses, new enrollments: $enrollCount. Totals now — Teachers: $tTotal, Students: $sTotal, Courses: $cTotal.";
    } catch (PDOException $e) {
        $error = "Seed failed: " . $e->getMessage();
    }
}

$tNow = 0;
$sNow = 0;
$cNow = 0;
try {
    $tNow = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn();
    $sNow = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
    $cNow = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
} catch (Exception $e) {
    // ignore
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seed Data - Digipadhai</title>
    <link rel="stylesheet" href="/digipadhai/assets/css/style.css">
</head>
<body>
<main class="container login-wrap">
    <h1>Seed Sample Data</h1>
    <div class="card">
        <p class="muted">Adds more teachers, about 20 students, and extra courses. Safe to run again (skips duplicates).</p>
        <p>Current: <strong><?php echo (int)$tNow; ?></strong> teachers, <strong><?php echo (int)$sNow; ?></strong> students, <strong><?php echo (int)$cNow; ?></strong> courses</p>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <p><a class="btn" href="/digipadhai/login.php">Go to Login</a></p>
            <div class="login-hint">
                <strong>Passwords:</strong><br>
                Teachers: teacher123<br>
                Students: student123<br>
                Admin: admin123<br><br>
                Example student: aarav.s1@digipadhai.test<br>
                Example teacher: bikash.teacher@digipadhai.test
            </div>
        <?php else: ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post">
                <button class="btn" type="submit">Add Sample Data</button>
            </form>
        <?php endif; ?>
        <p class="login-hint"><a href="/digipadhai/index.php">&larr; Home</a></p>
    </div>
</main>
</body>
</html>
