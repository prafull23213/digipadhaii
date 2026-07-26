<?php
/**
 * Digipadhai marketplace helpers (Byju's-style course sales).
 */
const PLATFORM_FEE_PERCENT = 20.0;

function marketplace_categories(): array {
    return [
        "SEE",
        "NEB 11",
        "NEB 12",
        "Bridge Course",
        "Entrance Prep",
        "Lok Sewa",
        "Skills",
        "Web Development",
        "Database",
        "General",
    ];
}

function marketplace_levels(): array {
    return ["Beginner", "Intermediate", "Advanced", "All levels"];
}

function format_npr($amount): string {
    return "Rs. " . number_format((float)$amount, 2);
}

function course_price_label($price): string {
    $p = (float)$price;
    return $p <= 0 ? "Free" : format_npr($p);
}

function split_payment(float $amount): array {
    $fee = round($amount * (PLATFORM_FEE_PERCENT / 100), 2);
    $teacher = round($amount - $fee, 2);
    return [$fee, $teacher];
}

function student_is_enrolled(PDO $pdo, int $course_id, int $student_id): bool {
    $stmt = $pdo->prepare("SELECT 1 FROM enrollments WHERE course_id = ? AND student_id = ?");
    $stmt->execute([$course_id, $student_id]);
    return (bool)$stmt->fetchColumn();
}

function enroll_student(PDO $pdo, int $course_id, int $student_id): void {
    $stmt = $pdo->prepare("INSERT IGNORE INTO enrollments (course_id, student_id) VALUES (?, ?)");
    $stmt->execute([$course_id, $student_id]);
}

function avg_course_rating(PDO $pdo, int $course_id): array {
    $stmt = $pdo->prepare("SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM course_reviews WHERE course_id = ?");
    $stmt->execute([$course_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return [
        "avg" => $row && $row["cnt"] > 0 ? round((float)$row["avg_r"], 1) : null,
        "count" => (int)($row["cnt"] ?? 0),
    ];
}

function course_progress_percent(PDO $pdo, int $course_id, int $student_id): int {
    $total = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE course_id = ?");
    $total->execute([$course_id]);
    $n = (int)$total->fetchColumn();
    if ($n === 0) {
        return 0;
    }
    $done = $pdo->prepare("SELECT COUNT(*) FROM material_progress mp
        JOIN materials m ON m.id = mp.material_id
        WHERE m.course_id = ? AND mp.student_id = ?");
    $done->execute([$course_id, $student_id]);
    return (int)round(((int)$done->fetchColumn() / $n) * 100);
}
