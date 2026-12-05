<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$error = '';

$departments = $pdo->query(
    "SELECT * FROM departments ORDER BY department_name ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $department_id = (int)$_POST['department_id'];

    if (
        $name === '' ||
        $username === '' ||
        $email === '' ||
        $password === '' ||
        $department_id <= 0
    ) {
        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO users
                (username, email, password_hash, role)
                VALUES (?, ?, ?, 'teacher')
            ");

            $stmt->execute([
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $user_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO teachers
                (user_id, department_id, name, email)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $user_id,
                $department_id,
                $name,
                $email
            ]);

            $pdo->commit();

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Teacher could not be added. Username or email may already exist.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Add Teacher</h3>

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
                required
            >

            <label class="form-label">Username</label>
            <input
                type="text"
                name="username"
                class="form-control mb-3"
                required
            >

            <label class="form-label">Email</label>
            <input
                type="email"
                name="email"
                class="form-control mb-3"
                required
            >

            <label class="form-label">Password</label>
            <input
                type="password"
                name="password"
                class="form-control mb-3"
                required
            >

            <label class="form-label">Department</label>

            <select name="department_id" class="form-select mb-3" required>
                <option value="">Select Department</option>

                <?php foreach ($departments as $department): ?>
                    <option value="<?= $department['department_id'] ?>">
                        <?= htmlspecialchars($department['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-success">
                Save Teacher
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>