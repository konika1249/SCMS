<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$error = '';

$sections = $pdo->query("
    SELECT sections.section_id,
           sections.section_name,
           departments.department_name
    FROM sections
    JOIN departments
    ON sections.department_id = departments.department_id
    ORDER BY departments.department_name, sections.section_name
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $section_id = (int)$_POST['section_id'];
    $enrollment_year = trim($_POST['enrollment_year']);

    if (
        $username === '' ||
        $email === '' ||
        $password === '' ||
        $section_id <= 0 ||
        $enrollment_year === ''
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
                VALUES (?, ?, ?, 'student')
            ");

            $stmt->execute([
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $user_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO students
                (user_id, section_id, enrollment_year)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $user_id,
                $section_id,
                $enrollment_year
            ]);

            $pdo->commit();

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Student could not be added. Username or email may already exist.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Add Student</h3>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">

        <form method="POST" class="col-md-6">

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

            <label class="form-label">Section</label>
            <select name="section_id" class="form-select mb-3" required>
                <option value="">Select Section</option>

                <?php foreach ($sections as $section): ?>
                    <option value="<?= $section['section_id'] ?>">
                        <?= htmlspecialchars(
                            $section['department_name'] . ' - ' .
                            $section['section_name']
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="form-label">Enrollment Year</label>
            <input
                type="text"
                name="enrollment_year"
                class="form-control mb-3"
                placeholder="Example: 2026"
                required
            >

            <button type="submit" class="btn btn-success">
                Save Student
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>