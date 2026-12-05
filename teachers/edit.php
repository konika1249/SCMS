<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("
    SELECT teachers.*, users.username
    FROM teachers
    JOIN users ON teachers.user_id = users.user_id
    WHERE teachers.teacher_id = ?
");

$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    die("Teacher not found.");
}

$departments = $pdo->query("
    SELECT * FROM departments
    ORDER BY department_name ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $department_id = (int)$_POST['department_id'];

    if (
        $name === '' ||
        $username === '' ||
        $email === '' ||
        $department_id <= 0
    ) {
        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } else {

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE users
                SET username = ?, email = ?
                WHERE user_id = ?
            ");

            $stmt->execute([
                $username,
                $email,
                $teacher['user_id']
            ]);

            $stmt = $pdo->prepare("
                UPDATE teachers
                SET name = ?, email = ?, department_id = ?
                WHERE teacher_id = ?
            ");

            $stmt->execute([
                $name,
                $email,
                $department_id,
                $id
            ]);

            $pdo->commit();

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Teacher could not be updated. Username or email may already exist.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Edit Teacher</h3>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">

        <form method="POST" class="col-md-6">

            <label class="form-label">Teacher Name</label>

            <input
                type="text"
                name="name"
                class="form-control mb-3"
                value="<?= htmlspecialchars($teacher['name']) ?>"
                required
            >

            <label class="form-label">Username</label>

            <input
                type="text"
                name="username"
                class="form-control mb-3"
                value="<?= htmlspecialchars($teacher['username']) ?>"
                required
            >

            <label class="form-label">Email</label>

            <input
                type="email"
                name="email"
                class="form-control mb-3"
                value="<?= htmlspecialchars($teacher['email']) ?>"
                required
            >

            <label class="form-label">Department</label>

            <select name="department_id" class="form-select mb-3" required>

                <?php foreach ($departments as $department): ?>

                    <option
                        value="<?= $department['department_id'] ?>"
                        <?= $department['department_id'] == $teacher['department_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($department['department_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn btn-primary">
                Update Teacher
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>