
<?php
require '../includes/auth.php';
require '../config/db.php';

require_login();

// Search and Filter
$search = trim($_GET['search'] ?? '');
$section_course_id = $_GET['section_course_id'] ?? '';

// Pagination Settings
$perPage = 20;
$page = isset($_GET['page']) && ctype_digit($_GET['page'])
    ? max(1, (int) $_GET['page'])
    : 1;

// Base SQL
$baseSql = "
    FROM enrollments
    JOIN students
        ON enrollments.student_id = students.student_id
    JOIN users
        ON students.user_id = users.user_id
    JOIN section_courses
        ON enrollments.section_course_id = section_courses.section_course_id
    JOIN courses
        ON section_courses.course_id = courses.course_id
    JOIN sections
        ON section_courses.section_id = sections.section_id
    WHERE 1=1
";

$params = [];

// Search Filter
if ($search !== '') {
    $baseSql .= "
        AND (
            users.username LIKE ?
            OR courses.course_name LIKE ?
            OR sections.section_name LIKE ?
        )
    ";

    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Course Filter
if ($section_course_id !== '' && ctype_digit($section_course_id)) {
    $baseSql .= " AND enrollments.section_course_id = ?";
    $params[] = (int) $section_course_id;
}

// Total Records
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    $baseSql
");

$countStmt->execute($params);
$totalRecords = (int) $countStmt->fetchColumn();

// Calculate Pagination
$totalPages = max(1, (int) ceil($totalRecords / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// Fetch Enrollments
$sql = "
    SELECT
        enrollments.enrollment_id,
        students.student_id,
        users.username,
        courses.course_name,
        sections.section_name,
        enrollments.enrollment_date,
        enrollments.grade
    $baseSql
    ORDER BY enrollments.enrollment_id DESC
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enrollments = $stmt->fetchAll();

// Get Section Courses for Filter
$sectionCourses = $pdo->query("
    SELECT
        section_courses.section_course_id,
        courses.course_name,
        sections.section_name
    FROM section_courses
    JOIN courses
        ON section_courses.course_id = courses.course_id
    JOIN sections
        ON section_courses.section_id = sections.section_id
")->fetchAll();

// Preserve Search and Filter in Pagination Links
$queryParams = $_GET;
unset($queryParams['page']);

include '../includes/header.php';
?>

<div class="container mt-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Enrollments</h2>

        <a href="../dashboard.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Add Enrollment Button -->
    <a href="add.php" class="btn btn-success mb-3">
        <i class="bi bi-plus-circle"></i> Add New Enrollment
    </a>

    <!-- Search and Filter Form -->
    <form method="GET" class="row mb-3">

        <div class="col-md-5 mb-2">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search student, course or section"
                value="<?= htmlspecialchars($search) ?>"
            >
        </div>

        <div class="col-md-4 mb-2">
            <select name="section_course_id" class="form-control">
                <option value="">All Courses</option>

                <?php foreach ($sectionCourses as $sc): ?>
                    <option
                        value="<?= $sc['section_course_id'] ?>"
                        <?= $section_course_id === (string)$sc['section_course_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($sc['course_name']) ?>
                        -
                        <?= htmlspecialchars($sc['section_name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-md-1 mb-2">
            <button type="submit" class="btn btn-primary w-100">
                Go
            </button>
        </div>

        <div class="col-md-2 mb-2">
            <a href="index.php" class="btn btn-secondary w-100">
                Reset
            </a>
        </div>

    </form>

    <!-- Enrollments Table -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Course</th>
                    <th>Section</th>
                    <th>Date</th>
                    <th>Grade</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($enrollments) > 0): ?>

                    <?php foreach ($enrollments as $enrollment): ?>
                        <tr>
                            <td><?= $enrollment['enrollment_id'] ?></td>

                            <td>
                                <?= htmlspecialchars($enrollment['username']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['course_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['section_name']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['enrollment_date']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($enrollment['grade'] ?? 'Not Graded') ?>
                            </td>

                            <td>
                                <a
                                    href="edit.php?id=<?= $enrollment['enrollment_id'] ?>"
                                    class="btn btn-warning btn-sm"
                                >
                                    Edit
                                </a>

                                <a
                                    href="delete.php?id=<?= $enrollment['enrollment_id'] ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Are you sure you want to delete this enrollment?')"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center">
                            No enrollments found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>
    </div>

    <!-- Pagination Information -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mt-3">

        <p class="mb-2">
            Showing
            <?= $totalRecords > 0 ? $offset + 1 : 0 ?>
            to
            <?= min($offset + $perPage, $totalRecords) ?>
            of
            <?= $totalRecords ?>
            enrollments
        </p>

        <!-- Pagination -->
        <nav>
            <ul class="pagination mb-2">

                <!-- Previous Button -->
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a
                        class="page-link"
                        href="?<?= htmlspecialchars(http_build_query(array_merge($queryParams, ['page' => max(1, $page - 1)]))) ?>"
                    >
                        Previous
                    </a>
                </li>

                <!-- Page Numbers -->
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a
                            class="page-link"
                            href="?<?= htmlspecialchars(http_build_query(array_merge($queryParams, ['page' => $i]))) ?>"
                        >
                            <?= $i ?>
                        </a>
                    </li>

                <?php endfor; ?>

                <!-- Next Button -->
                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                    <a
                        class="page-link"
                        href="?<?= htmlspecialchars(http_build_query(array_merge($queryParams, ['page' => min($totalPages, $page + 1)]))) ?>"
                    >
                        Next
                    </a>
                </li>

            </ul>
        </nav>

    </div>

</div>

<?php include '../includes/footer.php'; ?>
