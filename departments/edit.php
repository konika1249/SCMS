<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare(
    "SELECT * FROM departments WHERE department_id = ?"
);
$stmt->execute([$id]);
$department = $stmt->fetch();

if (!$department) {
    die("Department not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $department_name = trim($_POST['department_name']);

    if ($department_name === '') {
        $error = "Please enter department name.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE departments
                 SET department_name = ?
                 WHERE department_id = ?"
            );

            $stmt->execute([$department_name, $id]);

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            $error = "Department already exists or could not be updated.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Edit Department</h3>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">

        <form method="POST" class="col-md-6">

            <label class="form-label">Department Name</label>

            <input
                type="text"
                name="department_name"
                class="form-control mb-3"
                value="<?= htmlspecialchars($department['department_name']) ?>"
                required
            >

            <button type="submit" class="btn btn-primary">
                Update Department
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>