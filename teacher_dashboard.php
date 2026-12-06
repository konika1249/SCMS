<?php
require 'includes/auth.php';
require 'config/db.php';

require_login();

if ($_SESSION['role'] !== 'teacher') {
    header("Location: dashboard.php");
    exit;
}

// ---------- Teacher information ----------
$stmt = $pdo->prepare("
    SELECT
        teachers.teacher_id,
        teachers.name,
        teachers.email,
        departments.department_name
    FROM teachers
    JOIN departments ON teachers.department_id = departments.department_id
    WHERE teachers.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();

if (!$teacher) {
    die("Teacher information not found.");
}

// ---------- Save grade ----------
$message = '';
$validGrades = ['A+', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'F'];

if (isset($_GET['saved'])) {
    $message = '<div class="alert alert-success">Grade সফলভাবে save হয়েছে!</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enrollment_id'])) {
    $grade = $_POST['grade'] ?? '';

    if ($grade === '') {
        $grade = null;
    } elseif (!in_array($grade, $validGrades, true)) {
        die("Invalid grade.");
    }

    // শুধু নিজের course এর approved enrollment এ grade দেওয়া যাবে
    $stmt = $pdo->prepare("
        UPDATE enrollments
        JOIN section_courses
            ON section_courses.section_course_id = enrollments.section_course_id
        SET enrollments.grade = ?
        WHERE enrollments.enrollment_id = ?
          AND enrollments.status = 'approved'
          AND section_courses.teacher_id = ?
    ");
    $stmt->execute([$grade, $_POST['enrollment_id'], $teacher['teacher_id']]);

    header("Location: teacher_dashboard.php?saved=1");
    exit;
}

// ---------- Courses taught by this teacher ----------
$stmt = $pdo->prepare("
    SELECT
        sc.section_course_id,
        c.course_name,
        c.credits,
        sec.section_name,
        (SELECT COUNT(*) FROM enrollments e
         WHERE e.section_course_id = sc.section_course_id
           AND e.status = 'approved')       AS total_students,
        (SELECT COUNT(*) FROM enrollments e
         WHERE e.section_course_id = sc.section_course_id
           AND e.status = 'drop_requested') AS drop_requests,
        (SELECT COUNT(*) FROM enrollments e
         WHERE e.section_course_id = sc.section_course_id
           AND e.status = 'dropped')        AS dropped_students
    FROM section_courses sc
    JOIN courses c    ON c.course_id = sc.course_id
    JOIN sections sec ON sec.section_id = sc.section_id
    WHERE sc.teacher_id = ?
    ORDER BY c.course_name
");
$stmt->execute([$teacher['teacher_id']]);
$courses = $stmt->fetchAll();

// মোট সংখ্যা (উপরের সারাংশের জন্য)
$totalApproved = 0;
$totalDropReq  = 0;
$totalDropped  = 0;
foreach ($courses as $c) {
    $totalApproved += (int)$c['total_students'];
    $totalDropReq  += (int)$c['drop_requests'];
    $totalDropped  += (int)$c['dropped_students'];
}

// ---------- Students of all these courses (approved, drop requested, dropped) ----------
$stmt = $pdo->prepare("
    SELECT
        e.enrollment_id,
        e.section_course_id,
        e.grade,
        e.status,
        u.username,
        u.email
    FROM enrollments e
    JOIN students s         ON s.student_id = e.student_id
    JOIN users u            ON u.user_id = s.user_id
    JOIN section_courses sc ON sc.section_course_id = e.section_course_id
    WHERE sc.teacher_id = ?
      AND e.status IN ('approved', 'drop_requested', 'dropped')
    ORDER BY u.username
");
$stmt->execute([$teacher['teacher_id']]);

// course অনুযায়ী ভাগ: সক্রিয় (approved + drop_requested) ও dropped আলাদা
$activeByCourse  = [];
$droppedByCourse = [];
foreach ($stmt->fetchAll() as $row) {
    if ($row['status'] === 'dropped') {
        $droppedByCourse[$row['section_course_id']][] = $row;
    } else {
        $activeByCourse[$row['section_course_id']][] = $row;
    }
}

// drop request করা student সবার উপরে দেখাও
foreach ($activeByCourse as $k => $list) {
    usort($list, function ($a, $b) {
        $pa = $a['status'] === 'drop_requested' ? 0 : 1;
        $pb = $b['status'] === 'drop_requested' ? 0 : 1;
        return $pa <=> $pb ?: strcmp($a['username'], $b['username']);
    });
    $activeByCourse[$k] = $list;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teacher Dashboard | SCMS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { margin: 0; background: #f5f6fa; font-family: Arial, sans-serif; }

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

.main { margin-left: 235px; padding: 30px; }
.topbar {
    display: flex; justify-content: space-between;
    align-items: center; margin-bottom: 25px;
}
.welcome {
    background: #eae8fb; padding: 23px; border-radius: 10px;
    margin-bottom: 22px; color: #34345d;
}
.content-card {
    background: white; padding: 22px; border-radius: 10px;
    border: 1px solid #eeeef4; margin-bottom: 22px;
}
.section-heading { font-size: 19px; font-weight: bold; color: #34345d; margin-bottom: 18px; }
.info-label { color: #777; font-size: 13px; margin-bottom: 5px; }
.info-value { color: #34345d; font-weight: 600; margin-bottom: 18px; }
.table thead th { background: #f0effa; color: #34345d; font-weight: 600; }

/* Summary boxes */
.stat-grid {
    display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px; margin-bottom: 22px;
}
.stat-box {
    background: white; border: 1px solid #eeeef4; border-radius: 10px;
    padding: 16px 18px;
}
.stat-box span { display: block; color: #777; font-size: 13px; margin-bottom: 6px; }
.stat-box b { font-size: 28px; color: #34345d; }
.stat-box.drop { border-color: #93c5fd; }
.stat-box.drop b { color: #1d4ed8; }

/* Drop alert */
.drop-alert {
    background: #eff6ff; border: 1px solid #bfdbfe; border-left: 5px solid #2563eb;
    border-radius: 10px; padding: 14px 20px; margin-bottom: 22px;
    color: #1e3a8a; display: flex; justify-content: space-between;
    align-items: center; flex-wrap: wrap; gap: 10px;
}

tr.drop-row > td { background: #eff6ff !important; }

details summary { cursor: pointer; color: #64748b; font-size: 14px; }

@media(max-width: 768px) {
    .sidebar { width: 70px; padding: 20px 7px; }
    .logo { font-size: 12px; padding: 10px 0 25px; }
    .sidebar .menu-title { display: none; }
    .sidebar a { font-size: 0; text-align: center; padding: 13px 5px; }
    .sidebar a i { font-size: 20px; margin: 0; }
    .logout { left: 7px; right: 7px; }
    .main { margin-left: 70px; padding: 15px; }
    .stat-grid { grid-template-columns: 1fr; }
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

    <a href="teacher_dashboard.php" class="active">
        <i class="bi bi-grid"></i> Dashboard
    </a>

    <a href="#profile">
        <i class="bi bi-person"></i> My Profile
    </a>

    <a href="#courses">
        <i class="bi bi-book"></i> My Courses
    </a>

    <a href="#students">
        <i class="bi bi-people"></i> Students & Grades
    </a>

    <div class="logout">
        <a href="logout.php">
            <i class="bi bi-box-arrow-left"></i> Logout
        </a>
    </div>

</div>

<!-- Main Content -->
<div class="main">

    <div class="topbar">
        <div>
            <h3 class="fw-bold mb-1">Teacher Dashboard</h3>
            <p class="text-secondary mb-0">Student Course Management System</p>
        </div>

        <span class="badge text-bg-light p-2">
            <i class="bi bi-person-circle"></i> Teacher
        </span>
    </div>

    <!-- Welcome -->
    <div class="welcome">
        <h4>Welcome, <?= htmlspecialchars($teacher['name']) ?>!</h4>
        <p class="mb-0">
            Here you can see your courses, your approved students, drop requests and give grades.
        </p>
    </div>

    <!-- Drop alert -->
    <?php if ($totalDropReq > 0): ?>
        <div class="drop-alert">
            <div>
                <i class="bi bi-box-arrow-right"></i>
                <strong><?= $totalDropReq ?></strong>
                student(s) have requested to drop your courses. Waiting for admin approval.
            </div>
            <a href="#students" class="btn btn-sm btn-primary">See who</a>
        </div>
    <?php endif; ?>

    <!-- Summary -->
    <div class="stat-grid">
        <div class="stat-box">
            <span>Approved students</span>
            <b><?= $totalApproved ?></b>
        </div>
        <div class="stat-box <?= $totalDropReq > 0 ? 'drop' : '' ?>">
            <span>Drop requests (waiting)</span>
            <b><?= $totalDropReq ?></b>
        </div>
        <div class="stat-box">
            <span>Dropped students</span>
            <b><?= $totalDropped ?></b>
        </div>
    </div>

    <!-- Profile -->
    <div class="content-card" id="profile">

        <h5 class="section-heading">
            <i class="bi bi-person-circle"></i> My Profile
        </h5>

        <div class="row">
            <div class="col-md-4">
                <div class="info-label">Name</div>
                <div class="info-value"><?= htmlspecialchars($teacher['name']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="info-label">Email Address</div>
                <div class="info-value"><?= htmlspecialchars($teacher['email']) ?></div>
            </div>
            <div class="col-md-4">
                <div class="info-label">Department</div>
                <div class="info-value"><?= htmlspecialchars($teacher['department_name']) ?></div>
            </div>
        </div>

    </div>

    <!-- My Courses -->
    <div class="content-card" id="courses">

        <h5 class="section-heading">
            <i class="bi bi-book"></i> My Courses
        </h5>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Section</th>
                        <th>Credits</th>
                        <th>Approved Students</th>
                        <th>Drop Requests</th>
                        <th>Dropped</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($courses) > 0): ?>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><?= htmlspecialchars($c['course_name']) ?></td>
                                <td><?= htmlspecialchars($c['section_name']) ?></td>
                                <td><?= htmlspecialchars($c['credits']) ?></td>
                                <td><?= (int)$c['total_students'] ?></td>
                                <td>
                                    <?php if ($c['drop_requests'] > 0): ?>
                                        <span class="badge text-bg-primary"><?= (int)$c['drop_requests'] ?></span>
                                    <?php else: ?>
                                        0
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($c['dropped_students'] > 0): ?>
                                        <span class="badge text-bg-secondary"><?= (int)$c['dropped_students'] ?></span>
                                    <?php else: ?>
                                        0
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                তোমাকে এখনো কোনো course assign করা হয়নি।
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- Students & Grades -->
    <div id="students">

        <?= $message ?>

        <?php foreach ($courses as $c):
            $active  = $activeByCourse[$c['section_course_id']]  ?? [];
            $dropped = $droppedByCourse[$c['section_course_id']] ?? [];
        ?>

            <div class="content-card">

                <h5 class="section-heading">
                    <i class="bi bi-people"></i>
                    <?= htmlspecialchars($c['course_name']) ?>
                    — Section <?= htmlspecialchars($c['section_name']) ?>
                </h5>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Email</th>
                                <th style="width:300px;">Grade</th>
                            </tr>
                        </thead>
                        <tbody>

                            <?php if (count($active) > 0): ?>
                                <?php foreach ($active as $s): ?>

                                    <?php if ($s['status'] === 'drop_requested'): ?>

                                        <tr class="drop-row">
                                            <td>
                                                <?= htmlspecialchars($s['username']) ?>
                                                <span class="badge text-bg-primary ms-1">Drop requested</span>
                                            </td>
                                            <td><?= htmlspecialchars($s['email']) ?></td>
                                            <td>
                                                <span class="text-muted small">
                                                    Waiting for admin approval
                                                </span>
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <tr>
                                            <td><?= htmlspecialchars($s['username']) ?></td>
                                            <td><?= htmlspecialchars($s['email']) ?></td>
                                            <td>
                                                <form method="post" class="d-flex gap-2 m-0">
                                                    <input type="hidden" name="enrollment_id"
                                                           value="<?= (int)$s['enrollment_id'] ?>">

                                                    <select name="grade" class="form-select form-select-sm">
                                                        <option value="">-- Not graded --</option>
                                                        <?php foreach ($validGrades as $g): ?>
                                                            <option value="<?= $g ?>"
                                                                <?= $s['grade'] === $g ? 'selected' : '' ?>>
                                                                <?= $g ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>

                                                    <button class="btn btn-sm btn-primary">Save</button>
                                                </form>
                                            </td>
                                        </tr>

                                    <?php endif; ?>

                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">
                                        এই course এ এখনো কোনো approved student নেই।
                                    </td>
                                </tr>
                            <?php endif; ?>

                        </tbody>
                    </table>
                </div>

                <?php if (count($dropped) > 0): ?>
                    <details class="mt-2">
                        <summary>Dropped students (<?= count($dropped) ?>)</summary>

                        <div class="table-responsive mt-2">
                            <table class="table table-sm table-bordered align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Email</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dropped as $s): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($s['username']) ?></td>
                                            <td><?= htmlspecialchars($s['email']) ?></td>
                                            <td><span class="badge text-bg-secondary">Dropped</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </div>

</div>

</body>
</html>