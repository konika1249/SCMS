<?php
require 'includes/auth.php';
require 'config/db.php';

require_login();

if ($_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit;
}

// ---------- Student information ----------
$stmt = $pdo->prepare("
    SELECT
        students.student_id,
        students.section_id,
        users.username,
        users.email,
        departments.department_name,
        sections.section_name
    FROM students
    JOIN users ON students.user_id = users.user_id
    JOIN sections ON students.section_id = sections.section_id
    JOIN departments ON sections.department_id = departments.department_id
    WHERE students.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

if (!$student) {
    die("Student information not found.");
}

// ---------- Messages ----------
$messages = [
    'requested'      => ['success', 'Request sent. You will be enrolled once the admin approves it.'],
    'cancelled'      => ['secondary', 'Your enrollment request was cancelled.'],
    'drop_requested' => ['success', 'Drop request sent. The admin will review it.'],
    'drop_cancelled' => ['secondary', 'Your drop request was cancelled. The course stays active.'],
    'again'          => ['success', 'New enrollment request sent.'],
    'section_error'  => ['danger', 'You can only enroll in courses of your own section.'],
    'error'          => ['danger', 'This action is not allowed right now.'],
];

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sid = (int)$student['student_id'];
    $eid = (int)($_POST['enrollment_id'] ?? 0);
    $act = $_POST['action'] ?? 'enroll';
    $key = 'error';

    try {
        if ($act === 'enroll' && isset($_POST['section_course_id'])) {

            $stmt = $pdo->prepare("
                INSERT INTO enrollments (student_id, section_course_id, status)
                VALUES (?, ?, 'pending')
                ON DUPLICATE KEY UPDATE
                    grade = IF(status IN ('rejected','dropped'), NULL, grade),
                    enrollment_date = IF(status IN ('rejected','dropped'), CURDATE(), enrollment_date),
                    status = IF(status IN ('rejected','dropped'), 'pending', status)
            ");
            $stmt->execute([$sid, (int)$_POST['section_course_id']]);
            $key = 'requested';

        } elseif ($act === 'cancel') {

            $stmt = $pdo->prepare("
                DELETE FROM enrollments
                WHERE enrollment_id = ? AND student_id = ? AND status = 'pending'
            ");
            $stmt->execute([$eid, $sid]);
            $key = $stmt->rowCount() ? 'cancelled' : 'error';

        } elseif ($act === 'drop') {

            $stmt = $pdo->prepare("
                UPDATE enrollments SET status = 'drop_requested'
                WHERE enrollment_id = ? AND student_id = ?
                  AND status = 'approved'
                  AND (grade IS NULL OR grade = '')
            ");
            $stmt->execute([$eid, $sid]);
            $key = $stmt->rowCount() ? 'drop_requested' : 'error';

        } elseif ($act === 'keep') {

            $stmt = $pdo->prepare("
                UPDATE enrollments SET status = 'approved'
                WHERE enrollment_id = ? AND student_id = ? AND status = 'drop_requested'
            ");
            $stmt->execute([$eid, $sid]);
            $key = $stmt->rowCount() ? 'drop_cancelled' : 'error';

        } elseif ($act === 'again') {

            $stmt = $pdo->prepare("
                UPDATE enrollments
                SET status = 'pending', grade = NULL, enrollment_date = CURDATE()
                WHERE enrollment_id = ? AND student_id = ?
                  AND status IN ('rejected','dropped')
            ");
            $stmt->execute([$eid, $sid]);
            $key = $stmt->rowCount() ? 'again' : 'error';
        }
    } catch (PDOException $e) {
        $key = 'section_error';
    }

    header("Location: student_dashboard.php?msg=" . $key);
    exit;
}

$flash = $messages[$_GET['msg'] ?? ''] ?? null;

// ---------- Courses available to request ----------
$stmt = $pdo->prepare("
    SELECT sc.section_course_id, c.course_name, c.credits, t.name AS teacher
    FROM section_courses sc
    JOIN courses c  ON c.course_id = sc.course_id
    JOIN teachers t ON t.teacher_id = sc.teacher_id
    WHERE sc.section_id = ?
      AND sc.section_course_id NOT IN (
          SELECT section_course_id FROM enrollments
          WHERE student_id = ? AND status NOT IN ('rejected','dropped')
      )
");
$stmt->execute([$student['section_id'], $student['student_id']]);
$available = $stmt->fetchAll();

// ---------- Enrollments ----------
$stmt = $pdo->prepare("
    SELECT e.enrollment_id, c.course_name, c.credits,
           e.enrollment_date, e.status, e.grade
    FROM enrollments e
    JOIN section_courses sc ON sc.section_course_id = e.section_course_id
    JOIN courses c          ON c.course_id = sc.course_id
    WHERE e.student_id = ?
    ORDER BY e.enrollment_date DESC, e.enrollment_id DESC
");
$stmt->execute([$student['student_id']]);
$enrollments = $stmt->fetchAll();

// ---------- Summary numbers ----------
$gradePoints = ['A+'=>4.0,'A'=>4.0,'A-'=>3.7,'B+'=>3.3,'B'=>3.0,
                'B-'=>2.7,'C+'=>2.3,'C'=>2.0,'D'=>1.0,'F'=>0.0];
$points = 0; $gradedCredits = 0; $earned = 0;
$activeCount = 0; $pendingCount = 0;

foreach ($enrollments as $e) {
    if (in_array($e['status'], ['approved', 'drop_requested'], true)) {
        $activeCount++;
        if (!empty($e['grade'])) {
            $points        += $e['credits'] * $gradePoints[$e['grade']];
            $gradedCredits += $e['credits'];
            if ($e['grade'] !== 'F') {
                $earned += $e['credits'];
            }
        }
    }
    if ($e['status'] === 'pending') {
        $pendingCount++;
    }
}
$gpa = $gradedCredits > 0 ? number_format($points / $gradedCredits, 2) : 'N/A';

$badges = [
    'approved'       => ['success',   'Approved'],
    'pending'        => ['warning',   'Pending'],
    'rejected'       => ['danger',    'Rejected'],
    'drop_requested' => ['info',      'Drop requested'],
    'dropped'        => ['secondary', 'Dropped'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard | SCMS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { margin: 0; background: #f5f6fa; font-family: Arial, sans-serif; }

/* Sidebar */
.sidebar {
    width: 235px; height: 100vh; position: fixed; top: 0; left: 0;
    background: #34345d; padding: 25px 16px; color: white;
}
.logo { font-size: 23px; font-weight: bold; padding: 8px 12px 30px; }
.sidebar .menu-title {
    color: #aaaac5; font-size: 12px; margin: 15px 12px; text-transform: uppercase;
}
.sidebar a {
    display: block; color: #dedeee; text-decoration: none;
    padding: 13px 14px; margin-bottom: 7px; border-radius: 7px;
}
.sidebar a i { margin-right: 10px; }
.sidebar a:hover, .sidebar a.active { background: #7165d8; color: white; }
.logout { position: absolute; bottom: 20px; left: 16px; right: 16px; }

/* Main */
.main { margin-left: 235px; padding: 30px; }

.topbar {
    display: flex; justify-content: space-between;
    align-items: center; margin-bottom: 22px;
}

.welcome {
    background: #eae8fb; padding: 22px; border-radius: 10px;
    margin-bottom: 22px; color: #34345d;
}

.content-card {
    background: white; padding: 22px; border-radius: 10px;
    border: 1px solid #eeeef4; margin-bottom: 22px;
}

.section-heading { font-size: 19px; font-weight: bold; color: #34345d; margin-bottom: 18px; }

.info-label { color: #777; font-size: 13px; margin-bottom: 4px; }
.info-value { color: #34345d; font-weight: 600; margin-bottom: 4px; }

/* Summary cards */
.stat-grid {
    display: grid; grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px; margin-bottom: 22px;
}
.stat-box {
    background: white; border: 1px solid #eeeef4; border-radius: 10px;
    padding: 16px 18px;
}
.stat-box span { display: block; color: #777; font-size: 13px; margin-bottom: 6px; }
.stat-box b { font-size: 28px; color: #34345d; }
.stat-box.warn { border-color: #fcd34d; }

.table thead th { background: #f0effa; color: #34345d; font-weight: 600; }
.table td form { display: inline; margin: 0; }

@media (max-width: 992px) {
    .stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 768px) {
    .sidebar { width: 70px; padding: 20px 7px; }
    .logo { font-size: 12px; padding: 10px 0 25px; }
    .sidebar .menu-title { display: none; }
    .sidebar a { font-size: 0; text-align: center; padding: 13px 5px; }
    .sidebar a i { font-size: 20px; margin: 0; }
    .logout { left: 7px; right: 7px; }
    .main { margin-left: 70px; padding: 15px; }
}
</style>
</head>

<body>

<!-- Sidebar -->
<div class="sidebar">

    <div class="logo">
        <i class="bi bi-mortarboard-fill"></i> SCMS
    </div>

    <div class="menu-title">Menu</div>

    <a href="student_dashboard.php" class="active">
        <i class="bi bi-grid"></i> Dashboard
    </a>

    <a href="#profile">
        <i class="bi bi-person"></i> My Profile
    </a>

    <a href="#enroll">
        <i class="bi bi-plus-circle"></i> Enroll in Course
    </a>

    <a href="#enrollments">
        <i class="bi bi-journal-check"></i> My Enrollments
    </a>

    <div class="logout">
        <a href="logout.php">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </div>

</div>

<!-- Main -->
<div class="main">

    <div class="topbar">
        <div>
            <h3 class="fw-bold mb-1">Student Dashboard</h3>
            <p class="text-secondary mb-0">Student Course Management System</p>
        </div>

        <span class="badge text-bg-light p-2">
            <i class="bi bi-person-circle"></i> Student
        </span>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash[0] ?>">
            <?= htmlspecialchars($flash[1]) ?>
        </div>
    <?php endif; ?>

    <!-- Welcome -->
    <div class="welcome">
        <h4>Welcome, <?= htmlspecialchars($student['username']) ?>!</h4>
        <p class="mb-0">
            Welcome to your student dashboard. Here you can view your academic information,
            request course enrollment and see your grades.
        </p>
    </div>

    <!-- Summary -->
    <div class="stat-grid">
        <div class="stat-box"><span>GPA</span><b><?= $gpa ?></b></div>
        <div class="stat-box"><span>Credits earned</span><b><?= (int)$earned ?></b></div>
        <div class="stat-box"><span>Approved courses</span><b><?= $activeCount ?></b></div>
        <div class="stat-box <?= $pendingCount > 0 ? 'warn' : '' ?>">
            <span>Pending requests</span><b><?= $pendingCount ?></b>
        </div>
    </div>

    <!-- Profile -->
    <div class="content-card" id="profile">

        <h5 class="section-heading">
            <i class="bi bi-person-circle"></i> My Profile
        </h5>

        <div class="row">
            <div class="col-md-3 mb-2">
                <div class="info-label">Student Name</div>
                <div class="info-value"><?= htmlspecialchars($student['username']) ?></div>
            </div>
            <div class="col-md-3 mb-2">
                <div class="info-label">Email Address</div>
                <div class="info-value"><?= htmlspecialchars($student['email']) ?></div>
            </div>
            <div class="col-md-3 mb-2">
                <div class="info-label">Department</div>
                <div class="info-value"><?= htmlspecialchars($student['department_name']) ?></div>
            </div>
            <div class="col-md-3 mb-2">
                <div class="info-label">Section</div>
                <div class="info-value"><?= htmlspecialchars($student['section_name']) ?></div>
            </div>
        </div>

    </div>

    <!-- Enroll -->
    <div class="content-card" id="enroll">

        <h5 class="section-heading">
            <i class="bi bi-plus-circle"></i> Enroll in a Course
        </h5>

        <?php if (count($available) > 0): ?>

            <form method="post" class="row g-2">
                <input type="hidden" name="action" value="enroll">
                <div class="col-md-9">
                    <select name="section_course_id" class="form-select" required>
                        <option value="">-- Select a Course --</option>
                        <?php foreach ($available as $a): ?>
                            <option value="<?= (int)$a['section_course_id'] ?>">
                                <?= htmlspecialchars($a['course_name']) ?>
                                (<?= htmlspecialchars($a['credits']) ?> credits)
                                - <?= htmlspecialchars($a['teacher']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary w-100">Request Enroll</button>
                </div>
            </form>
            <div class="text-muted small mt-2">Your request will be reviewed by the admin.</div>

        <?php else: ?>
            <p class="text-muted mb-0">No new courses are available for your section.</p>
        <?php endif; ?>

    </div>

    <!-- Enrollments -->
    <div class="content-card" id="enrollments">

        <h5 class="section-heading">
            <i class="bi bi-journal-check"></i> My Enrollments & Grades
        </h5>

        <div class="table-responsive">

            <table class="table table-bordered table-hover align-middle">

                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Credits</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <th>Grade</th>
                        <th style="width:210px;">Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($enrollments) > 0): ?>

                    <?php foreach ($enrollments as $item):
                        $st      = $item['status'];
                        $badge   = $badges[$st] ?? ['secondary', $st];
                        $hasGrade = $item['grade'] !== null && $item['grade'] !== '';
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($item['course_name']) ?></td>
                            <td><?= (int)$item['credits'] ?></td>
                            <td><?= $item['enrollment_date'] ? htmlspecialchars($item['enrollment_date']) : '—' ?></td>

                            <td>
                                <span class="badge text-bg-<?= $badge[0] ?>">
                                    <?= htmlspecialchars($badge[1]) ?>
                                </span>
                            </td>

                            <td>
                                <?php if (!in_array($st, ['approved', 'drop_requested'], true)): ?>
                                    —
                                <?php elseif ($hasGrade): ?>
                                    <?= htmlspecialchars($item['grade']) ?>
                                <?php else: ?>
                                    <span class="text-muted">Not Published</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($st === 'pending'): ?>

                                    <form method="post"
                                          onsubmit="return confirm('Cancel this request?')">
                                        <input type="hidden" name="enrollment_id" value="<?= (int)$item['enrollment_id'] ?>">
                                        <button name="action" value="cancel"
                                                class="btn btn-sm btn-outline-secondary">Cancel request</button>
                                    </form>

                                <?php elseif ($st === 'approved' && $hasGrade): ?>

                                    <span class="text-muted small">
                                        <i class="bi bi-lock"></i> Graded
                                    </span>

                                <?php elseif ($st === 'approved'): ?>

                                    <form method="post"
                                          onsubmit="return confirm('Send a request to drop this course?')">
                                        <input type="hidden" name="enrollment_id" value="<?= (int)$item['enrollment_id'] ?>">
                                        <button name="action" value="drop"
                                                class="btn btn-sm btn-outline-danger">Drop course</button>
                                    </form>

                                <?php elseif ($st === 'drop_requested'): ?>

                                    <span class="text-muted small d-block mb-1">Waiting for admin</span>
                                    <form method="post">
                                        <input type="hidden" name="enrollment_id" value="<?= (int)$item['enrollment_id'] ?>">
                                        <button name="action" value="keep"
                                                class="btn btn-sm btn-outline-secondary">Cancel drop request</button>
                                    </form>

                                <?php else: ?>

                                    <form method="post">
                                        <input type="hidden" name="enrollment_id" value="<?= (int)$item['enrollment_id'] ?>">
                                        <button name="action" value="again"
                                                class="btn btn-sm btn-outline-primary">Request again</button>
                                    </form>

                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No enrollment records found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>