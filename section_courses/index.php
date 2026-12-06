
<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

// ---------- Search & Filters ----------
$search = trim($_GET['search'] ?? '');
$department_id = $_GET['department_id'] ?? '';
$section_id = $_GET['section_id'] ?? '';
$course_id = $_GET['course_id'] ?? '';

// ---------- Base Query ----------
$from = "
    FROM section_courses
    JOIN sections
        ON section_courses.section_id = sections.section_id
    JOIN departments
        ON sections.department_id = departments.department_id
    JOIN courses
        ON section_courses.course_id = courses.course_id
    JOIN teachers
        ON section_courses.teacher_id = teachers.teacher_id
    WHERE 1=1
";

$params = [];

// ---------- Search ----------
if ($search !== '') {
    $from .= " AND (
        section_courses.section_course_id LIKE ?
        OR departments.department_name LIKE ?
        OR sections.section_name LIKE ?
        OR courses.course_name LIKE ?
        OR teachers.name LIKE ?
    )";

    $keyword = "%$search%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

// ---------- Department Filter ----------
if ($department_id !== '' && ctype_digit($department_id)) {
    $from .= " AND sections.department_id = ?";
    $params[] = (int)$department_id;
}

// ---------- Section Filter ----------
if ($section_id !== '' && ctype_digit($section_id)) {
    $from .= " AND section_courses.section_id = ?";
    $params[] = (int)$section_id;
}

// ---------- Course Filter ----------
if ($course_id !== '' && ctype_digit($course_id)) {
    $from .= " AND section_courses.course_id = ?";
    $params[] = (int)$course_id;
}

// ---------- Pagination ----------
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));

// Total Rows
$countStmt = $pdo->prepare("SELECT COUNT(*) $from");
$countStmt->execute($params);

$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ---------- Fetch Section Courses ----------
$stmt = $pdo->prepare("
    SELECT
        section_courses.section_course_id,
        sections.section_name,
        departments.department_name,
        courses.course_name,
        teachers.name AS teacher_name

    $from

    ORDER BY section_courses.section_course_id ASC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute($params);
$section_courses = $stmt->fetchAll();

// ---------- Dropdown Data ----------
$departments = $pdo->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name
")->fetchAll();

$sections = $pdo->query("
    SELECT
        sections.section_id,
        sections.section_name,
        departments.department_name
    FROM sections
    JOIN departments
        ON sections.department_id = departments.department_id
    ORDER BY departments.department_name, sections.section_name
")->fetchAll();

$courses = $pdo->query("
    SELECT course_id, course_name
    FROM courses
    ORDER BY course_name
")->fetchAll();

// ---------- Pagination URL ----------
function pageUrl($p, $search, $department_id, $section_id, $course_id) {
    return '?' . http_build_query([
        'search' => $search,
        'department_id' => $department_id,
        'section_id' => $section_id,
        'course_id' => $course_id,
        'page' => $p
    ]);
}

include '../includes/header.php';
?>

<div class="container mt-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h3 class="mb-1">Manage Section Courses</h3>
            <p class="text-muted mb-0">
                Manage courses assigned to sections and teachers
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">

            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i>
                Back to Dashboard
            </a>

            <a href="add.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i>
                Assign Course
            </a>

        </div>

    </div>

    <!-- Search & Filters -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" class="row">

                <!-- Search Bar -->
                <div class="col-md-4 mb-2">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search ID, department, section, course or teacher..."
                        value="<?= htmlspecialchars($search) ?>"
                    >

                </div>

                <!-- Department Filter -->
                <div class="col-md-2 mb-2">

                    <select name="department_id" class="form-control">

                        <option value="">All Departments</option>

                        <?php foreach ($departments as $department): ?>

                            <option
                                value="<?= $department['department_id'] ?>"
                                <?= $department_id === (string)$department['department_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($department['department_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Section Filter -->
                <div class="col-md-2 mb-2">

                    <select name="section_id" class="form-control">

                        <option value="">All Sections</option>

                        <?php foreach ($sections as $section): ?>

                            <option
                                value="<?= $section['section_id'] ?>"
                                <?= $section_id === (string)$section['section_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($section['department_name'] . ' - ' . $section['section_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Course Filter -->
                <div class="col-md-2 mb-2">

                    <select name="course_id" class="form-control">

                        <option value="">All Courses</option>

                        <?php foreach ($courses as $course): ?>

                            <option
                                value="<?= $course['course_id'] ?>"
                                <?= $course_id === (string)$course['course_id'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($course['course_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Search Button -->
                <div class="col-md-2 mb-2">

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Search
                    </button>

                </div>

                <!-- Reset Button -->
                <div class="col-md-2 mb-2">

                    <a href="index.php" class="btn btn-secondary w-100">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </a>

                </div>

            </form>

        </div>

    </div>

    <!-- Total Assignments -->
    <p class="text-muted">
        Total Assigned Courses: <strong><?= $totalRows ?></strong>
    </p>

    <!-- Section Courses Table -->
    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover table-striped align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>ID</th>
                            <th>Department</th>
                            <th>Section</th>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($section_courses) > 0): ?>

                            <?php foreach ($section_courses as $item): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($item['section_course_id']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['department_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['section_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['course_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($item['teacher_name']) ?>
                                    </td>

                                    <td>

                                        <div class="d-flex gap-1">

                                            <a
                                                href="edit.php?id=<?= $item['section_course_id'] ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                                Edit
                                            </a>

                                            <a
                                                href="delete.php?id=<?= $item['section_course_id'] ?>"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this assignment?')"
                                            >
                                                <i class="bi bi-trash"></i>
                                                Delete
                                            </a>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    No assigned courses found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>

        <nav class="mt-4">

            <ul class="pagination justify-content-center">

                <!-- Previous -->
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(pageUrl($page - 1, $search, $department_id, $section_id, $course_id)) ?>"
                    >
                        &laquo; Previous
                    </a>

                </li>

                <!-- Page Numbers -->
                <?php
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);

                for ($i = $start; $i <= $end; $i++):
                ?>

                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">

                        <a
                            class="page-link"
                            href="<?= htmlspecialchars(pageUrl($i, $search, $department_id, $section_id, $course_id)) ?>"
                        >
                            <?= $i ?>
                        </a>

                    </li>

                <?php endfor; ?>

                <!-- Next -->
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(pageUrl($page + 1, $search, $department_id, $section_id, $course_id)) ?>"
                    >
                        Next &raquo;
                    </a>

                </li>

            </ul>

        </nav>

        <p class="text-center text-muted small">
            Page <?= $page ?> of <?= $totalPages ?>
        </p>

    <?php endif; ?>

</div>

<?php include '../includes/footer.php'; ?>
