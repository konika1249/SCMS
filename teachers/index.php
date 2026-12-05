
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
$department_id = $_GET['department_id'] ?? '';

// ---------- Pagination Settings ----------
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));

// ---------- Filter Query ----------
$from = "
    FROM teachers
    JOIN users ON teachers.user_id = users.user_id
    JOIN departments ON teachers.department_id = departments.department_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $from .= " AND (
        teachers.name LIKE ?
        OR teachers.email LIKE ?
        OR users.username LIKE ?
    )";

    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($department_id !== '' && ctype_digit($department_id)) {
    $from .= " AND teachers.department_id = ?";
    $params[] = (int)$department_id;
}

// ---------- Total Teachers & Pages ----------
$countStmt = $pdo->prepare("SELECT COUNT(*) $from");
$countStmt->execute($params);

$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

if ($page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $perPage;

// ---------- Fetch Teachers ----------
$stmt = $pdo->prepare("
    SELECT teachers.*,
           users.username,
           departments.department_name
    $from
    ORDER BY teachers.teacher_id DESC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute($params);
$teachers = $stmt->fetchAll();

// ---------- Department Dropdown ----------
$departments = $pdo->query("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name
")->fetchAll();

// ---------- Pagination URL Function ----------
function pageUrl($p, $search, $department_id) {
    return '?' . http_build_query([
        'search' => $search,
        'department_id' => $department_id,
        'page' => $p
    ]);
}

include '../includes/header.php';
?>

<div class="container mt-4">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">

        <div>
            <h2 class="mb-1">Manage Teachers</h2>
            <p class="text-muted mb-0">
                Manage all teachers and department information
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap">

            <a href="../dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i>
                Back to Dashboard
            </a>

            <a href="add.php" class="btn btn-success">
                <i class="bi bi-plus-circle"></i>
                Add New Teacher
            </a>

        </div>

    </div>

    <!-- Search & Department Filter -->
    <div class="card shadow-sm mb-4">

        <div class="card-body">

            <form method="GET" class="row">

                <div class="col-md-5 mb-2">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search by name, email or username"
                        value="<?= htmlspecialchars($search) ?>"
                    >

                </div>

                <div class="col-md-3 mb-2">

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

        </div>

    </div>

    <!-- Total Teachers -->
    <p class="text-muted">
        Total Teachers: <strong><?= $totalRows ?></strong>
    </p>

    <!-- Teachers Table -->
    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped table-hover align-middle">

                    <thead class="table-dark">

                        <tr>
                            <th>Teacher ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (count($teachers) > 0): ?>

                            <?php foreach ($teachers as $teacher): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($teacher['teacher_id']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($teacher['name']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($teacher['username']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($teacher['email']) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($teacher['department_name']) ?>
                                    </td>

                                    <td>

                                        <div class="d-flex gap-1">

                                            <a
                                                href="edit.php?id=<?= $teacher['teacher_id'] ?>"
                                                class="btn btn-warning btn-sm"
                                            >
                                                <i class="bi bi-pencil-square"></i>
                                                Edit
                                            </a>

                                            <a
                                                href="delete.php?id=<?= $teacher['teacher_id'] ?>"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Are you sure you want to delete this teacher?')"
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
                                    No teachers found.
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
                        href="<?= htmlspecialchars(pageUrl($page - 1, $search, $department_id)) ?>"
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
                            href="<?= htmlspecialchars(pageUrl($i, $search, $department_id)) ?>"
                        >
                            <?= $i ?>
                        </a>

                    </li>

                <?php endfor; ?>

                <!-- Next -->
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                    <a
                        class="page-link"
                        href="<?= htmlspecialchars(pageUrl($page + 1, $search, $department_id)) ?>"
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
