<?php
/**
 * Auth-gated file download. Never expose /uploads/ directly.
 * Free preview materials are open without login.
 * Usage: download.php?type=material|submission|paper&id=123
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$type = $_GET["type"] ?? "";
$id = (int)($_GET["id"] ?? 0);
$role = current_role();
$uid = current_user_id();
$file_path = null;
$download_name = "file";

if ($id <= 0 || !in_array($type, ["material", "submission", "paper"], true)) {
    http_response_code(400);
    exit("Invalid download request.");
}

if ($type === "material") {
    $stmt = $pdo->prepare("SELECT m.* FROM materials m
        JOIN courses c ON c.id = m.course_id
        WHERE m.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row["file_path"])) {
        http_response_code(404);
        exit("File not found.");
    }

    $allowed = !empty($row["is_preview"]);
    if (!$allowed) {
        require_login();
        $role = current_role();
        $uid = current_user_id();
        if ($role === "admin") {
            $allowed = true;
        } elseif ($role === "teacher") {
            $chk = $pdo->prepare("SELECT 1 FROM courses WHERE id = ? AND teacher_id = ?");
            $chk->execute([$row["course_id"], $uid]);
            $allowed = (bool)$chk->fetchColumn();
        } else {
            $chk = $pdo->prepare("SELECT 1 FROM enrollments WHERE course_id = ? AND student_id = ?");
            $chk->execute([$row["course_id"], $uid]);
            $allowed = (bool)$chk->fetchColumn();
        }
    }

    if ($allowed && $role === "student" && $uid) {
        $en = $pdo->prepare("SELECT 1 FROM enrollments WHERE course_id = ? AND student_id = ?");
        $en->execute([$row["course_id"], $uid]);
        if ($en->fetchColumn()) {
            try {
                $prog = $pdo->prepare("INSERT IGNORE INTO material_progress (material_id, student_id) VALUES (?, ?)");
                $prog->execute([$id, $uid]);
            } catch (PDOException $e) { /* table may be missing before upgrade */ }
        }
    }

    if (!$allowed) {
        http_response_code(403);
        exit("Access denied.");
    }
    $file_path = $row["file_path"];
    $download_name = basename($file_path);
}

if ($type === "submission") {
    require_login();
    $role = current_role();
    $uid = current_user_id();

    $stmt = $pdo->prepare("SELECT s.*, a.course_id FROM submissions s
        JOIN assignments a ON a.id = s.assignment_id
        WHERE s.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row["file_path"])) {
        http_response_code(404);
        exit("File not found.");
    }

    $allowed = false;
    if ($role === "admin") {
        $allowed = true;
    } elseif ($role === "teacher") {
        $chk = $pdo->prepare("SELECT 1 FROM courses WHERE id = ? AND teacher_id = ?");
        $chk->execute([$row["course_id"], $uid]);
        $allowed = (bool)$chk->fetchColumn();
    } elseif ((int)$row["student_id"] === (int)$uid) {
        $allowed = true;
    }

    if (!$allowed) {
        http_response_code(403);
        exit("Access denied.");
    }
    $file_path = $row["file_path"];
    $download_name = basename($file_path);
}

if ($type === "paper") {
    require_login();
    $stmt = $pdo->prepare("SELECT * FROM practice_papers WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row["file_path"])) {
        http_response_code(404);
        exit("File not found.");
    }
    $file_path = $row["file_path"];
    $download_name = basename($file_path);
}

$full = __DIR__ . "/" . $file_path;
if (!is_file($full)) {
    http_response_code(404);
    exit("File missing on server.");
}

$mime = "application/octet-stream";
$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
$map = [
    "pdf" => "application/pdf",
    "txt" => "text/plain",
    "png" => "image/png",
    "jpg" => "image/jpeg",
    "jpeg" => "image/jpeg",
    "zip" => "application/zip",
    "doc" => "application/msword",
    "docx" => "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
    "ppt" => "application/vnd.ms-powerpoint",
    "pptx" => "application/vnd.openxmlformats-officedocument.presentationml.presentation",
];
if (isset($map[$ext])) {
    $mime = $map[$ext];
}

header("Content-Type: " . $mime);
header("Content-Length: " . filesize($full));
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $download_name) . '"');
header("X-Content-Type-Options: nosniff");
readfile($full);
exit;
