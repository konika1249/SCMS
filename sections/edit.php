<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare(
    "SELECT * FROM sections WHERE section_id = ?"
);
$stmt->execute([$id]);
$section = $stmt->fetch();

if (!$section) {
    die("Section not found.");
}

$departments = $pdo->query(
    "SELECT * FROM departments ORDER BY department_name ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $department_id = (int)$_POST['department_id'];
    $section_name = trim($_POST['section_name']);
    $academic_year = trim($_POST['academic_year']);

    if ($department_id <= 0 || $section_name === '' || $academic_year === '') {
        $error = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare(
                "UPDATE sections
                 SET department_id = ?, section_name = ?, academic_year = ?
                 WHERE section_id = ?"
            );

            $stmt->execute([
                $department_id,
                $section_name,
                $academic_year,
                $id
            ]);

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            $error = "Section could not be updated.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Edit Section</h3>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">

        <form method="POST" class="col-md-6">

            <label class="form-label">Department</label>

            <select name="department_id" class="form-select mb-3" required>
                <?php foreach ($departments as $department): ?>
                    <option
                        value="<?= $department['department_id'] ?>"
                        <?= $department['department_id'] == $section['department_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($department['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="form-label">Section Name</label>

            <input
                type="text"
                name="section_name"
                class="form-control mb-3"
                value="<?= htmlspecialchars($section['section_name']) ?>"
                required
            >

            <label class="form-label">Academic Year</label>

            <input
                type="text"
                name="academic_year"
                class="form-control mb-3"
                value="<?= htmlspecialchars($section['academic_year']) ?>"
                required
            >

            <button type="submit" class="btn btn-primary">
                Update Section
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>