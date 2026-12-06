
<?php
require '../includes/auth.php';
require '../config/db.php';

require_login();

// শুধু Admin এই পাতা দেখতে পারবে
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$credits = $_GET['credits'] ?? '';

$sort = $_GET['sort'] ?? 'course_id';
$order = $_GET['order'] ?? 'DESC';

// ---------- Sorting Validation ----------
$allowedSort = ['course_id', 'course_name', 'credits'];

if (!in_array($sort, $allowedSort, true)) {
    $sort = 'course_id';
}

if (!in_array($order, ['ASC', 'DESC'], true)) {
    $order = 'DESC';
}

// ---------- Pagination Settings ----------
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));

// ---------- Filter Query ----------
$from = " FROM courses WHERE 1=1";

$params = [];

if ($search !== '') {
    $from .= " AND course_name LIKE ?";
    $params[] = "%$search%";
}

if ($credits !== '' && ctype_digit($credits)) {
    $from .= " AND credits = ?";
    $params[] = (int)$credits;
}

// ---------- Total Courses & Pages ----------
$countStmt = $pdo->prepare("SELECT COUNT(*) $from");
$countStmt->execute($params);

$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ---------- Fetch Courses ----------
$sql = "
    SELECT *
    $from
    ORDER BY $sort $order
    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$courses = $stmt->fetchAll();

// ---------- Pagination URL Function ----------
function pageUrl($p, $search, $credits, $sort, $order) {
    return '?' . http_build_query([
        'search' => $search,
        'credits' => $credits,
        'sort' => $sort,
        'order' => $order,
        'page' => $p
    ]);
}

include '../includes/header.php';
?>

<div class="container mt-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h2 class="mb-1">Manage Courses</h2>
            <p class="text-muted mb-0">
                Manage all courses and credit information
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">

            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i>
                Back to Dashboard
            </a>

            <a href="add.php" class="btn btn-success">
                <i class="bi bi-plus-circle"></i>
                Add New Course
            </a>

        </div>

    </div>

    <!-- Search, Filter & Sorting -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" class="row">

                <!-- Search -->
                <div class="col-md-5 mb-2">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search course name"
                        value="<?= htmlspecialchars($search) ?>"
                    >

                </div>

                <!-- Credits Filter -->
                <div class="col-md-3 mb-2">

                    <select name="credits" class="form-control">

                        <option value="">All Credits</option>

                        <?php for ($i = 1; $i <= 6; $i++): ?>

                            <option
                                value="<?= $i ?>"
                                <?= $credits === (string)$i ? 'selected' : '' ?>
                            >
                                <?= $i ?> Credit
                            </option>

                        <?php endfor; ?>

                    </select>

                </div>

                <!-- Sort By -->
                <div class="col-md-3 mb-2">

                    <select name="sort" class="form-control">

                        <option value="course_id"
                            <?= $sort === 'course_id' ? 'selected' : '' ?>>
                            Course ID
                        </option>

                        <option value="course_name"
                            <?= $sort === 'course_name' ? 'selected' : '' ?>>
                            Course Name
                        </option>

                        <option value="credits"
                            <?= $sort === 'credits' ? 'selected' : '' ?>>
                            Credits
                        </option>

                    </select>

                </div>

                <!-- Order -->
                <div class="col-md-3 mb-2">

                    <select name="order" class="form-control">

                        <option value="ASC"
                            <?= $order === 'ASC' ? 'selected' : '' ?>>
                            Ascending (A-Z)
                        </option>

                        <option value="DESC"
                            <?= $order === 'DESC' ? 'selected' : '' ?>>
                            Descending (Z-A)
                        </option>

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

    <!-- Total Courses -->
    <p class="text-muted">
        Total Courses: <strong><?= $totalRows ?></strong>
    </p>

    <!-- Courses Table -->
    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped table-hover align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>Course ID</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($courses) > 0): ?>

                            <?php foreach ($courses as $course): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($course['course_id']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($course['course_name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($course['credits']) ?>
                                    </td>

                                    <td>

                                        <div class="d-flex gap-1">

                                            <a
                                                href="edit.php?id=<?= $course['course_id'] ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                                Edit
                                            </a>

                                            <a
                                                href="delete.php?id=<?= $course['course_id'] ?>"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this course?')"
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
                                <td colspan="4" class="text-center text-muted">
                                    No courses found.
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
                        href="<?= htmlspecialchars(pageUrl($page - 1, $search, $credits, $sort, $order)) ?>"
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
                            href="<?= htmlspecialchars(pageUrl($i, $search, $credits, $sort, $order)) ?>"
                        >
                            <?= $i ?>
                        </a>

                    </li>

                <?php endfor; ?>

                <!-- Next -->
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(pageUrl($page + 1, $search, $credits, $sort, $order)) ?>"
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
