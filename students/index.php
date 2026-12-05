
<?php
require '../includes/auth.php';
require '../config/db.php';

require_login();

// শুধু admin এই পাতা দেখতে পারবে
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit;
}

$search     = trim($_GET['search'] ?? '');
$section_id = $_GET['section_id'] ?? '';

$perPage = 20;
$page    = max(1, (int)($_GET['page'] ?? 1));

// ---------- Filter ----------
$from = "
    FROM students
    JOIN users ON students.user_id = users.user_id
    JOIN sections ON students.section_id = sections.section_id
    JOIN departments ON sections.department_id = departments.department_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $from .= " AND (users.username LIKE ? OR users.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($section_id !== '' && ctype_digit($section_id)) {
    $from .= " AND students.section_id = ?";
    $params[] = (int)$section_id;
}

// ---------- মোট row ও পাতা ----------
$countStmt = $pdo->prepare("SELECT COUNT(*) $from");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ---------- এই পাতার row ----------
$stmt = $pdo->prepare("
    SELECT students.*,
           users.username,
           users.email,
           sections.section_name,
           departments.department_name
    $from
    ORDER BY students.student_id DESC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute($params);
$students = $stmt->fetchAll();

// ---------- Dropdown এর জন্য Section ----------
$sections = $pdo->query("
    SELECT sections.section_id,
           CONCAT(departments.department_name, ' - ', sections.section_name) AS label
    FROM sections
    JOIN departments
    ON sections.department_id = departments.department_id
    ORDER BY departments.department_name, sections.section_name
")->fetchAll();

// ---------- Page URL Function ----------
function pageUrl($p, $search, $section_id) {
    return '?' . http_build_query([
        'search'     => $search,
        'section_id' => $section_id,
        'page'       => $p,
    ]);
}

include '../includes/header.php';
?>

<div class="container mt-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <h2 class="mb-0">Manage Students</h2>

        <div class="d-flex gap-2">

            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>

            <a href="add.php" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> Add New Student
            </a>

        </div>

    </div>

    <!-- Search & Filter -->
    <form method="GET" class="row mb-3">

        <div class="col-md-5 mb-2">
            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search by username or email"
                value="<?= htmlspecialchars($search) ?>"
            >
        </div>

        <div class="col-md-3 mb-2">

            <select name="section_id" class="form-control">

                <option value="">All Sections</option>

                <?php foreach ($sections as $section): ?>

                    <option
                        value="<?= $section['section_id'] ?>"
                        <?= $section_id === (string)$section['section_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($section['label']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-2 mb-2">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bi bi-search"></i> Search
            </button>
        </div>

        <div class="col-md-2 mb-2">
            <a href="index.php" class="btn btn-secondary w-100">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
            </a>
        </div>

    </form>

    <!-- Total Students -->
    <p class="text-muted">
        Total students: <strong><?= $totalRows ?></strong>
    </p>

    <!-- Students Table -->
    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped table-hover align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>Student ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Section</th>
                            <th>Enrollment Year</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($students) > 0): ?>

                            <?php foreach ($students as $student): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($student['student_id']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['username']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['email']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['department_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['section_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($student['enrollment_year']) ?>
                                    </td>

                                    <td>

                                        <div class="d-flex gap-1">

                                            <a
                                                href="edit.php?id=<?= $student['student_id'] ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </a>

                                            <a
                                                href="delete.php?id=<?= $student['student_id'] ?>"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this student?')"
                                            >
                                                <i class="bi bi-trash"></i> Delete
                                            </a>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No students found.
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

                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(pageUrl($page - 1, $search, $section_id)) ?>"
                    >
                        &laquo; Previous
                    </a>

                </li>

                <?php
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);

                for ($i = $start; $i <= $end; $i++):
                ?>

                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">

                        <a
                            class="page-link"
                            href="<?= htmlspecialchars(pageUrl($i, $search, $section_id)) ?>"
                        >
                            <?= $i ?>
                        </a>

                    </li>

                <?php endfor; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(pageUrl($page + 1, $search, $section_id)) ?>"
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
