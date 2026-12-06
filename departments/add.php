<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $department_name = trim($_POST['department_name']);

    if ($department_name === '') {
        $error = "Please enter department name.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO departments (department_name) VALUES (?)"
            );

            $stmt->execute([$department_name]);

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            $error = "Department already exists or could not be added.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Add Department</h3>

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
                placeholder="Enter department name"
                required
            >

            <button type="submit" class="btn btn-success">
                Save Department
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>