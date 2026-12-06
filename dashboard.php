<?php
require 'includes/auth.php';
require 'config/db.php';

require_login();

// Redirect students and teachers
if ($_SESSION['role'] === 'student') {
    header("Location: student_dashboard.php");
    exit;
}

if ($_SESSION['role'] === 'teacher') {
    header("Location: teacher_dashboard.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    die('Access denied');
}

// ---------- Dashboard থেকেই Approve / Reject (enrollment ও drop) ----------
// action => [এখনকার status, নতুন status]
$map = [
    'approve'      => ['pending',        'approved'],
    'reject'       => ['pending',        'rejected'],
    'approve_drop' => ['drop_requested', 'dropped'],
    'reject_drop'  => ['drop_requested', 'approved'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['enrollment_id'])
    && isset($map[$_POST['action'] ?? ''])) {

    [$from, $to] = $map[$_POST['action']];

    $stmt = $pdo->prepare("
        UPDATE enrollments SET status = ?
        WHERE enrollment_id = ? AND status = ?
    ");
    $stmt->execute([$to, (int)$_POST['enrollment_id'], $from]);

    header("Location: dashboard.php?done=" . $_POST['action']);
    exit;
}

$flashMessages = [
    'approve'      => 'Enrollment approved.',
    'reject'       => 'Enrollment rejected.',
    'approve_drop' => 'Drop request approved. The student is no longer enrolled.',
    'reject_drop'  => 'Drop request rejected. The student stays enrolled.',
];
$flash = $flashMessages[$_GET['done'] ?? ''] ?? '';

// ---------- System Statistics ----------
$studentCount    = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$teacherCount    = (int)$pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$courseCount     = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$departmentCount = (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$sectionCount    = (int)$pdo->query("SELECT COUNT(*) FROM sections")->fetchColumn();

$enrollmentCount = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status = 'approved'")->fetchColumn();
$pendingCount    = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status = 'pending'")->fetchColumn();
$rejectedCount   = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status = 'rejected'")->fetchColumn();
$dropCount       = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status = 'drop_requested'")->fetchColumn();
$droppedCount    = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status = 'dropped'")->fetchColumn();

// ---------- Doughnut chart ----------
$totalEnr = $enrollmentCount + $pendingCount + $rejectedCount + $dropCount + $droppedCount;
$circ     = 2 * M_PI * 38;
$segments = [
    ['Approved',       $enrollmentCount, '#16a34a'],
    ['Pending',        $pendingCount,    '#f59e0b'],
    ['Rejected',       $rejectedCount,   '#ef4444'],
    ['Drop requested', $dropCount,       '#2563eb'],
    ['Dropped',        $droppedCount,    '#94a3b8'],
];

// ---------- Students by department (top 6) ----------
$deptRows = $pdo->query("
    SELECT d.department_name, COUNT(s.student_id) AS total
    FROM departments d
    LEFT JOIN sections sec ON sec.department_id = d.department_id
    LEFT JOIN students s   ON s.section_id = sec.section_id
    GROUP BY d.department_id, d.department_name
    ORDER BY total DESC, d.department_name
    LIMIT 6
")->fetchAll();
$maxDept = 0;
foreach ($deptRows as $r) {
    $maxDept = max($maxDept, (int)$r['total']);
}

// ---------- Recent requests (pending ও drop) ----------
function recentRequests($pdo, $status) {
    $stmt = $pdo->prepare("
        SELECT e.enrollment_id, e.enrollment_date, u.username,
               c.course_name, sec.section_name
        FROM enrollments e
        JOIN students s         ON s.student_id = e.student_id
        JOIN users u            ON u.user_id = s.user_id
        JOIN section_courses sc ON sc.section_course_id = e.section_course_id
        JOIN courses c          ON c.course_id = sc.course_id
        JOIN sections sec       ON sec.section_id = sc.section_id
        WHERE e.status = ?
        ORDER BY e.enrollment_id DESC
        LIMIT 5
    ");
    $stmt->execute([$status]);
    return $stmt->fetchAll();
}

$recent      = recentRequests($pdo, 'pending');
$recentDrops = recentRequests($pdo, 'drop_requested');

// ---------- Stat cards ----------
$stats = [
    ['Students',    $studentCount,    'bi-mortarboard-fill', 'blue',   'students/'],
    ['Teachers',    $teacherCount,    'bi-person-workspace', 'green',  'teachers/'],
    ['Courses',     $courseCount,     'bi-book-fill',        'purple', 'courses/'],
    ['Departments', $departmentCount, 'bi-building-fill',    'cyan',   'departments/'],
    ['Sections',    $sectionCount,    'bi-grid-fill',        'indigo', 'sections/'],
    ['Approved',    $enrollmentCount, 'bi-check-circle-fill','orange', 'enrollments/'],
    ['Pending',     $pendingCount,    'bi-hourglass-split',  'amber',  'approve_enrollments.php'],
    ['Rejected',    $rejectedCount,   'bi-x-circle-fill',    'red',    'enrollments/'],
];

include 'includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
/* ===== SCMS ADMIN DASHBOARD ===== */

.scms-dashboard {
    display: flex;
    min-height: calc(100vh - 60px);
    background: #f4f7fc;
    font-family: 'Segoe UI', sans-serif;
}

/* ===== SIDEBAR ===== */

.scms-sidebar {
    width: 250px;
    min-width: 250px;
    background: #14244f;
    color: white;
    padding: 20px 14px;
    display: flex;
    flex-direction: column;
}

.scms-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 4px 10px 18px;
    border-bottom: 1px solid rgba(255,255,255,0.15);
    margin-bottom: 14px;
}

.scms-brand-icon { font-size: 30px; }

.scms-brand h4 {
    margin: 0;
    font-weight: 700;
    font-size: 22px;
    line-height: 1.1;
}

.scms-brand small {
    color: #b9c9ed;
    font-size: 11px;
}

.scms-menu-label {
    color: #91a6d0;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
    padding: 4px 13px 8px;
}

.scms-sidebar a {
    display: flex;
    align-items: center;
    gap: 12px;
    color: #dce7ff;
    text-decoration: none;
    padding: 10px 14px;
    margin-bottom: 3px;
    border-radius: 9px;
    font-size: 14px;
    transition: 0.2s;
}

.scms-sidebar a:hover {
    background: rgba(59,130,246,0.25);
    color: white;
}

.scms-sidebar a.active {
    background: #2563eb;
    color: white;
}

.scms-nav-icon {
    font-size: 17px;
    width: 22px;
    text-align: center;
}

.scms-badge {
    margin-left: auto;
    background: #f59e0b;
    color: #412402;
    border-radius: 10px;
    padding: 1px 8px;
    font-size: 11px;
    font-weight: 700;
}

.scms-sidebar-bottom {
    margin-top: auto;
    border-top: 1px solid rgba(255,255,255,0.15);
    padding-top: 12px;
}

.scms-admin-profile {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 6px 10px 10px;
}

.scms-admin-avatar {
    width: 38px;
    height: 38px;
    background: #397cf5;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 19px;
}

.scms-admin-profile strong { font-size: 14px; }

/* ===== MAIN ===== */

.scms-main {
    flex: 1;
    min-width: 0;
    padding: 28px;
}

.scms-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 22px;
}

.scms-topbar h2 {
    color: #14254b;
    font-weight: 700;
    font-size: 28px;
    margin-bottom: 4px;
}

.scms-topbar p {
    color: #74819a;
    margin: 0;
    font-size: 14px;
}

.scms-date {
    background: white;
    border: 1px solid #e2e8f0;
    padding: 10px 16px;
    border-radius: 10px;
    color: #334155;
    font-size: 14px;
}

.scms-flash {
    background: #dcfce7;
    border: 1px solid #86efac;
    color: #166534;
    padding: 10px 16px;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: 14px;
}

/* ===== ALERT ===== */

.scms-alert {
    background: #fff8e5;
    border: 1px solid #fde3a2;
    border-left: 5px solid #f5ae19;
    border-radius: 12px;
    padding: 14px 20px;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    flex-wrap: wrap;
}

.scms-alert strong { color: #a16207; font-size: 20px; }
.scms-alert span   { color: #805b13; }

.scms-alert a {
    background: #172554;
    color: white;
    text-decoration: none;
    padding: 9px 17px;
    border-radius: 8px;
    font-size: 13px;
}

.scms-alert a:hover { background: #2563eb; }

/* Drop alert (নীল) */
.scms-alert.drop {
    background: #eff6ff;
    border-color: #bfdbfe;
    border-left-color: #2563eb;
}

.scms-alert.drop strong { color: #1d4ed8; }
.scms-alert.drop span   { color: #1e3a8a; }

/* ===== TITLES ===== */

.scms-section-title {
    color: #172554;
    font-size: 19px;
    font-weight: 700;
    margin: 0 0 14px;
}

/* ===== STAT CARDS ===== */

.scms-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.scms-stat-card {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 130px;
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 14px;
    padding: 18px 20px;
    text-decoration: none;
    box-shadow: 0 3px 12px rgba(20,40,80,0.045);
    transition: 0.2s;
}

.scms-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(20,40,80,0.10);
}

.scms-stat-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    font-size: 20px;
    border-radius: 11px;
}

.scms-stat-card h6 {
    color: #64748b;
    font-size: 14px;
    font-weight: 600;
    margin: 12px 0 2px;
}

.scms-stat-card h3 {
    font-size: 30px;
    color: #172554;
    font-weight: 700;
    margin: 0;
}

.scms-stat-card.blue   .scms-stat-icon { background: #e0edff; color: #1d4ed8; }
.scms-stat-card.green  .scms-stat-icon { background: #dcfce7; color: #15803d; }
.scms-stat-card.purple .scms-stat-icon { background: #ede9fe; color: #6d28d9; }
.scms-stat-card.cyan   .scms-stat-icon { background: #cffafe; color: #0e7490; }
.scms-stat-card.indigo .scms-stat-icon { background: #e0e7ff; color: #4338ca; }
.scms-stat-card.orange .scms-stat-icon { background: #ffedd5; color: #c2410c; }
.scms-stat-card.amber  .scms-stat-icon { background: #fef3c7; color: #b45309; }
.scms-stat-card.red    .scms-stat-icon { background: #fee2e2; color: #b91c1c; }

.scms-stat-card.amber { border-color: #fcd34d; }

/* ===== PANELS (charts / table) ===== */

.scms-panels {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr);
    gap: 16px;
    margin-bottom: 16px;
}

.scms-panel {
    background: white;
    border: 1px solid #e9edf5;
    border-radius: 14px;
    padding: 18px 20px;
    box-shadow: 0 3px 12px rgba(20,40,80,0.045);
}

.scms-panel.gap-top { margin-top: 16px; }

.scms-panel h5 {
    color: #172554;
    font-size: 16px;
    font-weight: 700;
    margin: 0 0 14px;
}

.scms-donut {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
}

.scms-legend div {
    font-size: 13px;
    color: #475569;
    margin-bottom: 8px;
}

.scms-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    border-radius: 3px;
    margin-right: 8px;
}

.scms-bars {
    display: grid;
    grid-template-columns: 140px minmax(0, 1fr) 34px;
    gap: 10px 12px;
    align-items: center;
    font-size: 13px;
    color: #475569;
}

.scms-bars .name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.scms-track {
    height: 10px;
    background: #eef2f7;
    border-radius: 5px;
}

.scms-fill {
    height: 10px;
    background: #2563eb;
    border-radius: 5px;
}

.scms-bars .num { text-align: right; font-weight: 600; color: #172554; }

.scms-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.scms-table th {
    color: #64748b;
    font-weight: 600;
    text-align: left;
    padding: 8px 6px;
    border-bottom: 1px solid #e5e9f2;
}

.scms-table td {
    padding: 9px 6px;
    border-bottom: 1px solid #eef1f6;
    color: #334155;
}

.scms-table form { display: inline; margin: 0; }

.scms-btn {
    border: 0;
    border-radius: 6px;
    padding: 4px 11px;
    font-size: 12px;
    cursor: pointer;
    color: white;
}

.scms-btn.ok  { background: #16a34a; }
.scms-btn.no  { background: #dc2626; }
.scms-btn:hover { opacity: .88; }

.scms-empty {
    text-align: center;
    color: #94a3b8;
    padding: 18px 0;
    font-size: 13px;
}

.scms-footer {
    text-align: center;
    padding: 18px 10px 4px;
    color: #94a3b8;
    font-size: 12px;
}

/* ===== RESPONSIVE ===== */

@media (max-width: 1100px) {
    .scms-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .scms-panels { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
    .scms-dashboard { flex-direction: column; }
    .scms-sidebar { width: 100%; min-width: 100%; }
    .scms-main { padding: 20px 15px; }
    .scms-topbar h2 { font-size: 23px; }
    .scms-table { display: block; overflow-x: auto; }
}

@media (max-width: 480px) {
    .scms-stats-grid { grid-template-columns: 1fr; }
    .scms-bars { grid-template-columns: 100px minmax(0, 1fr) 30px; }
}
</style>


<div class="scms-dashboard">

    <!-- SIDEBAR -->

    <aside class="scms-sidebar">

        <div class="scms-brand">
            <i class="bi bi-mortarboard-fill scms-brand-icon"></i>
            <div>
                <h4>SCMS</h4>
                <small>Course Management</small>
            </div>
        </div>

        <div class="scms-menu-label">MAIN MENU</div>

        <a href="dashboard.php" class="active">
            <i class="bi bi-speedometer2 scms-nav-icon"></i> Dashboard
        </a>

        <a href="departments/">
            <i class="bi bi-building scms-nav-icon"></i> Departments
        </a>

        <a href="sections/">
            <i class="bi bi-grid scms-nav-icon"></i> Sections
        </a>

        <a href="students/">
            <i class="bi bi-mortarboard scms-nav-icon"></i> Students
        </a>

        <a href="teachers/">
            <i class="bi bi-person-workspace scms-nav-icon"></i> Teachers
        </a>

        <a href="courses/">
            <i class="bi bi-book scms-nav-icon"></i> Courses
        </a>

        <a href="section_courses/">
            <i class="bi bi-diagram-3 scms-nav-icon"></i> Section Courses
        </a>

        <a href="enrollments/">
            <i class="bi bi-journal-text scms-nav-icon"></i> Enrollments
        </a>

        <a href="approve_enrollments.php">
            <i class="bi bi-patch-check scms-nav-icon"></i> Approvals
            <?php if ($pendingCount + $dropCount > 0): ?>
                <span class="scms-badge"><?= $pendingCount + $dropCount ?></span>
            <?php endif; ?>
        </a>

        <div class="scms-sidebar-bottom">

            <div class="scms-admin-profile">
                <div class="scms-admin-avatar">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div>
                    <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Administrator') ?></strong><br>
                    <small style="color:#a9bddf;">System Admin</small>
                </div>
            </div>

            <a href="logout.php">
                <i class="bi bi-box-arrow-left scms-nav-icon"></i> Logout
            </a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="scms-main">

        <!-- HEADER -->

        <div class="scms-topbar">

            <div>
                <h2>Admin Dashboard</h2>
                <p>Welcome back, Admin! Here's an overview of your system.</p>
            </div>

            <div class="scms-date">
                <i class="bi bi-calendar3"></i> <?= date('F d, Y') ?>
            </div>

        </div>

        <?php if ($flash): ?>
            <div class="scms-flash">
                <i class="bi bi-check-circle"></i> <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>

        <!-- PENDING ALERT -->

        <?php if ($pendingCount > 0): ?>

            <div class="scms-alert">

                <div>
                    <strong><?= $pendingCount ?></strong>
                    <span> enrollment requests are waiting for approval.</span>
                </div>

                <a href="approve_enrollments.php">View all requests →</a>

            </div>

        <?php endif; ?>

        <!-- DROP ALERT -->

        <?php if ($dropCount > 0): ?>

            <div class="scms-alert drop">

                <div>
                    <strong><?= $dropCount ?></strong>
                    <span> course drop requests are waiting for approval.</span>
                </div>

                <a href="approve_enrollments.php">View drop requests →</a>

            </div>

        <?php endif; ?>


        <!-- STATISTICS -->

        <h4 class="scms-section-title">System Statistics</h4>

        <div class="scms-stats-grid">

            <?php foreach ($stats as $stat): ?>

                <a href="<?= htmlspecialchars($stat[4]) ?>" class="scms-stat-card <?= $stat[3] ?>">

                    <div class="scms-stat-icon">
                        <i class="bi <?= $stat[2] ?>"></i>
                    </div>

                    <div>
                        <h6><?= htmlspecialchars($stat[0]) ?></h6>
                        <h3><?= number_format($stat[1]) ?></h3>
                    </div>

                </a>

            <?php endforeach; ?>

        </div>


        <!-- CHARTS -->

        <div class="scms-panels">

            <!-- Enrollment status -->
            <div class="scms-panel">

                <h5>Enrollment status</h5>

                <div class="scms-donut">

                    <svg width="130" height="130" viewBox="0 0 100 100"
                         role="img" aria-label="Enrollment status chart">

                        <circle cx="50" cy="50" r="38" fill="none"
                                stroke="#eef2f7" stroke-width="16"/>

                        <?php
                        $offset = 0;
                        if ($totalEnr > 0):
                            foreach ($segments as $seg):
                                $len = $seg[1] / $totalEnr * $circ;
                                if ($len <= 0) continue;
                        ?>
                            <circle cx="50" cy="50" r="38" fill="none"
                                    stroke="<?= $seg[2] ?>" stroke-width="16"
                                    stroke-dasharray="<?= round($len, 2) ?> <?= round($circ - $len, 2) ?>"
                                    stroke-dashoffset="<?= round(-$offset, 2) ?>"
                                    transform="rotate(-90 50 50)"/>
                        <?php
                                $offset += $len;
                            endforeach;
                        endif;
                        ?>

                        <text x="50" y="48" text-anchor="middle"
                              font-size="14" font-weight="700" fill="#172554">
                            <?= number_format($totalEnr) ?>
                        </text>
                        <text x="50" y="60" text-anchor="middle"
                              font-size="7" fill="#64748b">total</text>

                    </svg>

                    <div class="scms-legend">
                        <?php foreach ($segments as $seg): ?>
                            <div>
                                <span class="scms-dot" style="background:<?= $seg[2] ?>"></span>
                                <?= $seg[0] ?>:
                                <strong><?= number_format($seg[1]) ?></strong>
                                <?php if ($totalEnr > 0): ?>
                                    (<?= round($seg[1] / $totalEnr * 100) ?>%)
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                </div>

            </div>

            <!-- Students by department -->
            <div class="scms-panel">

                <h5>Students by department</h5>

                <?php if (count($deptRows) > 0): ?>
                    <div class="scms-bars">
                        <?php foreach ($deptRows as $r):
                            $w = $maxDept > 0 ? round($r['total'] / $maxDept * 100) : 0;
                        ?>
                            <span class="name" title="<?= htmlspecialchars($r['department_name']) ?>">
                                <?= htmlspecialchars($r['department_name']) ?>
                            </span>
                            <div class="scms-track">
                                <div class="scms-fill" style="width:<?= $w ?>%"></div>
                            </div>
                            <span class="num"><?= (int)$r['total'] ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="scms-empty">No data yet.</div>
                <?php endif; ?>

            </div>

        </div>


        <!-- RECENT PENDING REQUESTS -->

        <div class="scms-panel">

            <h5>Recent pending requests</h5>

            <?php if (count($recent) > 0): ?>

                <table class="scms-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['username']) ?></td>
                                <td><?= htmlspecialchars($r['course_name']) ?></td>
                                <td><?= htmlspecialchars($r['section_name']) ?></td>
                                <td><?= $r['enrollment_date'] ? htmlspecialchars($r['enrollment_date']) : '—' ?></td>
                                <td>
                                    <form method="post">
                                        <input type="hidden" name="enrollment_id"
                                               value="<?= (int)$r['enrollment_id'] ?>">
                                        <button name="action" value="approve"
                                                class="scms-btn ok">Approve</button>
                                    </form>
                                    <form method="post"
                                          onsubmit="return confirm('Reject this request?')">
                                        <input type="hidden" name="enrollment_id"
                                               value="<?= (int)$r['enrollment_id'] ?>">
                                        <button name="action" value="reject"
                                                class="scms-btn no">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <div class="scms-empty">No pending requests.</div>
            <?php endif; ?>

        </div>


        <!-- RECENT DROP REQUESTS -->

        <div class="scms-panel gap-top">

            <h5>Recent drop requests</h5>

            <?php if (count($recentDrops) > 0): ?>

                <table class="scms-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Course</th>
                            <th>Section</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentDrops as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['username']) ?></td>
                                <td><?= htmlspecialchars($r['course_name']) ?></td>
                                <td><?= htmlspecialchars($r['section_name']) ?></td>
                                <td><?= $r['enrollment_date'] ? htmlspecialchars($r['enrollment_date']) : '—' ?></td>
                                <td>
                                    <form method="post"
                                          onsubmit="return confirm('Approve this drop request?')">
                                        <input type="hidden" name="enrollment_id"
                                               value="<?= (int)$r['enrollment_id'] ?>">
                                        <button name="action" value="approve_drop"
                                                class="scms-btn ok">Approve drop</button>
                                    </form>
                                    <form method="post"
                                          onsubmit="return confirm('Reject this drop request?')">
                                        <input type="hidden" name="enrollment_id"
                                               value="<?= (int)$r['enrollment_id'] ?>">
                                        <button name="action" value="reject_drop"
                                                class="scms-btn no">Reject drop</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <div class="scms-empty">No drop requests.</div>
            <?php endif; ?>

        </div>


        <!-- FOOTER -->

        <div class="scms-footer">
            © <?= date('Y') ?> Student Course Management System.
            All Rights Reserved.
        </div>

    </main>

</div>

<?php include 'includes/footer.php'; ?>