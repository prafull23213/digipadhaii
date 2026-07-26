<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/marketplace.php';

$page_title = "Payments";

$gross = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid'")->fetchColumn();
$fees = (float)$pdo->query("SELECT COALESCE(SUM(platform_fee),0) FROM payments WHERE status = 'paid'")->fetchColumn();
$count = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'paid'")->fetchColumn();

$rows = $pdo->query("SELECT p.*, c.title AS course_title, s.name AS student_name, t.name AS teacher_name
    FROM payments p
    JOIN courses c ON c.id = p.course_id
    JOIN users s ON s.id = p.student_id
    JOIN users t ON t.id = p.teacher_id
    WHERE p.status = 'paid'
    ORDER BY p.paid_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Marketplace Payments</h1>

<div class="stats">
    <div class="stat"><strong><?php echo format_npr($gross); ?></strong>Gross revenue</div>
    <div class="stat"><strong><?php echo format_npr($fees); ?></strong>Platform fees</div>
    <div class="stat"><strong><?php echo $count; ?></strong>Successful payments</div>
</div>

<div class="card">
    <table>
        <tr><th>Date</th><th>Course</th><th>Student</th><th>Teacher</th><th>Amount</th><th>Fee</th><th>Method</th><th>Ref</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?php echo htmlspecialchars($r["paid_at"] ?? ""); ?></td>
            <td><?php echo htmlspecialchars($r["course_title"]); ?></td>
            <td><?php echo htmlspecialchars($r["student_name"]); ?></td>
            <td><?php echo htmlspecialchars($r["teacher_name"]); ?></td>
            <td><?php echo format_npr($r["amount"]); ?></td>
            <td><?php echo format_npr($r["platform_fee"]); ?></td>
            <td><?php echo htmlspecialchars($r["method"]); ?></td>
            <td class="muted"><?php echo htmlspecialchars($r["transaction_ref"] ?? ""); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (count($rows) === 0): ?>
        <tr><td colspan="8">No payments yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
