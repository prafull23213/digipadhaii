<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('teacher');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$teacher_id = current_user_id();
$page_title = "My Earnings";

$stmt = $pdo->prepare("SELECT COALESCE(SUM(teacher_earning),0) FROM payments WHERE teacher_id = ? AND status = 'paid'");
$stmt->execute([$teacher_id]);
$total_earn = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE teacher_id = ? AND status = 'paid'");
$stmt->execute([$teacher_id]);
$gross = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE teacher_id = ? AND status = 'paid'");
$stmt->execute([$teacher_id]);
$sales = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT p.*, c.title AS course_title, u.name AS student_name
    FROM payments p
    JOIN courses c ON c.id = p.course_id
    JOIN users u ON u.id = p.student_id
    WHERE p.teacher_id = ? AND p.status = 'paid'
    ORDER BY p.paid_at DESC LIMIT 50");
$stmt->execute([$teacher_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>My Earnings</h1>
<p class="muted">Platform keeps <?php echo (int)PLATFORM_FEE_PERCENT; ?>% on each paid enrollment. Payouts are recorded here (demo).</p>

<div class="stats">
    <div class="stat"><strong><?php echo format_npr($total_earn); ?></strong>Your earnings</div>
    <div class="stat"><strong><?php echo format_npr($gross); ?></strong>Gross sales</div>
    <div class="stat"><strong><?php echo $sales; ?></strong>Paid enrollments</div>
</div>

<div class="card">
    <h2>Recent sales</h2>
    <table>
        <tr><th>Date</th><th>Course</th><th>Student</th><th>Paid</th><th>Your cut</th><th>Method</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?php echo htmlspecialchars($r["paid_at"] ?? $r["created_at"]); ?></td>
            <td><?php echo htmlspecialchars($r["course_title"]); ?></td>
            <td><?php echo htmlspecialchars($r["student_name"]); ?></td>
            <td><?php echo format_npr($r["amount"]); ?></td>
            <td><?php echo format_npr($r["teacher_earning"]); ?></td>
            <td><?php echo htmlspecialchars($r["method"]); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($rows) === 0): ?>
        <tr><td colspan="6">No sales yet. Publish a paid course on the marketplace.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
