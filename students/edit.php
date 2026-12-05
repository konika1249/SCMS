<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("
    SELECT students.*, users.username, users.email
    FROM students
    JOIN users ON students.user_id = users.user_id
    WHERE students.student_id = ?
");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    die("Student not found.");
}

$sections = $pdo->query("
    SELECT sections.section_id, sections.section_name,
           departments.department_name
    FROM sections
    JOIN departments
    ON sections.department_id = departments.department_id
    ORDER BY departments.department_name, sections.section_name
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $section_id = (int)$_POST['section_id'];
    $enrollment_year = trim($_POST['enrollment_year']);

    if ($username === '' || $email === '' ||
        $section_id <= 0 || $enrollment_year === '') {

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
                $student['user_id']
            ]);

            $stmt = $pdo->prepare("
                UPDATE students
                SET section_id = ?, enrollment_year = ?
                WHERE student_id = ?
            ");

            $stmt->execute([
                $section_id,
                $enrollment_year,
                $id
            ]);

            $pdo->commit();

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Student information could not be updated. Username or email may already exist.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Edit Student</h3>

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
                value="<?= htmlspecialchars($student['username']) ?>"
                required
            >

            <label class="form-label">Email</label>
            <input
                type="email"
                name="email"
                class="form-control mb-3"
                value="<?= htmlspecialchars($student['email']) ?>"
                required
            >

            <label class="form-label">Section</label>

            <select name="section_id" class="form-select mb-3" required>
                <?php foreach ($sections as $section): ?>
                    <option
                        value="<?= $section['section_id'] ?>"
                        <?= $section['section_id'] == $student['section_id'] ? 'selected' : '' ?>
                    >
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
                value="<?= htmlspecialchars($student['enrollment_year']) ?>"
                required
            >

            <button type="submit" class="btn btn-primary">
                Update Student
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>