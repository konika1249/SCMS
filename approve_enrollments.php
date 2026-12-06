<?php
require 'includes/auth.php';
require 'config/db.php';

require_login();

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// action => [এখনকার status, নতুন status]
$map = [
    'approve'      => ['pending',        'approved'],
    'reject'       => ['pending',        'rejected'],
    'approve_drop' => ['drop_requested', 'dropped'],
    'reject_drop'  => ['drop_requested', 'approved'],
];

// Approve / Reject (enrollment ও drop দুটোই)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($map[$_POST['action'] ?? ''])) {
    [$from, $to] = $map[$_POST['action']];

    $stmt = $pdo->prepare("
        UPDATE enrollments SET status = ?
        WHERE enrollment_id = ? AND status = ?
    ");
    $stmt->execute([$to, (int)($_POST['enrollment_id'] ?? 0), $from]);

    header("Location: approve_enrollments.php?done=" . $_POST['action']);
    exit;
}

$messages = [
    'approve'      => '<div class="alert alert-success">The enrollment request has been approved.</div>',
    'reject'       => '<div class="alert alert-secondary">The enrollment request has been rejected.</div>',
    'approve_drop' => '<div class="alert alert-success">The drop request has been approved. The student is no longer enrolled in this course.</div>',
    'reject_drop'  => '<div class="alert alert-secondary">The drop request has been rejected. The student stays enrolled.</div>',
];
$message = $messages[$_GET['done'] ?? ''] ?? '';

// একই query দিয়ে pending ও drop দুই ধরনের request আনা
function fetchRequests($pdo, $status) {
    $stmt = $pdo->prepare("
        SELECT
            e.enrollment_id,
            e.enrollment_date,
            u.username,
            u.email,
            c.course_name,
            sec.section_name,
            t.name AS teacher
        FROM enrollments e
        JOIN students s         ON s.student_id = e.student_id
        JOIN users u            ON u.user_id = s.user_id
        JOIN section_courses sc ON sc.section_course_id = e.section_course_id
        JOIN courses c          ON c.course_id = sc.course_id
        JOIN sections sec       ON sec.section_id = sc.section_id
        JOIN teachers t         ON t.teacher_id = sc.teacher_id
        WHERE e.status = ?
        ORDER BY e.enrollment_date, e.enrollment_id
    ");
    $stmt->execute([$status]);
    return $stmt->fetchAll();
}

$pending = fetchRequests($pdo, 'pending');
$drops   = fetchRequests($pdo, 'drop_requested');

// Table আঁকার function (দুই তালিকায় একই ছাঁচ)
function renderTable($rows, $yesAction, $yesLabel, $noAction, $noLabel, $confirmText, $emptyText) {
    ?>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Teacher</th>
                    <th>Date</th>
                    <th style="width:220px;">Action</th>
                </tr>
            </thead>
            <tbody>

                <?php if (count($rows) > 0): ?>
                    <?php foreach ($rows as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['username']) ?></td>
                            <td><?= htmlspecialchars($p['email']) ?></td>
                            <td><?= htmlspecialchars($p['course_name']) ?></td>
                            <td><?= htmlspecialchars($p['section_name']) ?></td>
                            <td><?= htmlspecialchars($p['teacher']) ?></td>
                            <td><?= $p['enrollment_date'] ? htmlspecialchars($p['enrollment_date']) : '—' ?></td>
                            <td>
                                <form method="post" class="d-flex gap-2 m-0">
                                    <input type="hidden" name="enrollment_id"
                                           value="<?= htmlspecialchars($p['enrollment_id']) ?>">
                                    <button name="action" value="<?= $yesAction ?>"
                                            class="btn btn-sm btn-success"><?= $yesLabel ?></button>
                                    <button name="action" value="<?= $noAction ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('<?= $confirmText ?>')"><?= $noLabel ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">
                            <?= $emptyText ?>
                        </td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>
    </div>
    <?php
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enrollment Approvals | SCMS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f5f6fa; font-family: Arial, sans-serif; }
.content-card {
    background: white; padding: 22px; border-radius: 10px;
    border: 1px solid #eeeef4; margin-bottom: 22px;
}
.section-heading { font-size: 19px; font-weight: bold; color: #34345d; }
.table thead th { background: #f0effa; color: #34345d; font-weight: 600; }
</style>
</head>
<body>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold m-0">Enrollment Approvals</h3>
        <a href="dashboard.php" class="btn btn-outline-secondary">← Dashboard</a>
    </div>

    <?= $message ?>

    <!-- Pending enrollment requests -->
    <div class="content-card">

        <h5 class="section-heading mb-3">
            Pending Requests (<?= count($pending) ?>)
        </h5>

        <?php renderTable(
            $pending,
            'approve', 'Approve',
            'reject',  'Reject',
            'Do you want to reject it?',
            'There are no pending requests.'
        ); ?>

    </div>

    <!-- Drop requests -->
    <div class="content-card">

        <h5 class="section-heading mb-3">
            Course Drop Requests (<?= count($drops) ?>)
        </h5>

        <?php renderTable(
            $drops,
            'approve_drop', 'Approve Drop',
            'reject_drop',  'Reject Drop',
            'Do you want to reject this drop request?',
            'There are no drop requests.'
        ); ?>

    </div>

</div>

</body>
</html>