<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);
$error = '';

$stmt = $pdo->prepare("
    SELECT * FROM section_courses
    WHERE section_course_id = ?
");
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    die("Course assignment not found.");
}

$sections = $pdo->query("
    SELECT sections.section_id, sections.section_name,
           departments.department_name
    FROM sections
    JOIN departments
    ON sections.department_id = departments.department_id
    ORDER BY departments.department_name, sections.section_name
")->fetchAll();

$courses = $pdo->query("
    SELECT * FROM courses ORDER BY course_name ASC
")->fetchAll();

$teachers = $pdo->query("
    SELECT teacher_id, name FROM teachers ORDER BY name ASC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $section_id = (int)$_POST['section_id'];
    $course_id = (int)$_POST['course_id'];
    $teacher_id = (int)$_POST['teacher_id'];

    if ($section_id <= 0 || $course_id <= 0 || $teacher_id <= 0) {
        $error = "Please select all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE section_courses
                SET section_id = ?, course_id = ?, teacher_id = ?
                WHERE section_course_id = ?
            ");

            $stmt->execute([
                $section_id,
                $course_id,
                $teacher_id,
                $id
            ]);

            header("Location: index.php");
            exit;

        } catch (PDOException $e) {
            $error = "Course assignment could not be updated.";
        }
    }
}

include '../includes/header.php';
?>

<h3 class="mb-4">Edit Course Assignment</h3>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">

        <form method="POST" class="col-md-6">

            <label class="form-label">Section</label>

            <select name="section_id" class="form-select mb-3" required>
                <?php foreach ($sections as $section): ?>
                    <option
                        value="<?= $section['section_id'] ?>"
                        <?= $section['section_id'] == $item['section_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $section['department_name'] . ' - ' .
                            $section['section_name']
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="form-label">Course</label>

            <select name="course_id" class="form-select mb-3" required>
                <?php foreach ($courses as $course): ?>
                    <option
                        value="<?= $course['course_id'] ?>"
                        <?= $course['course_id'] == $item['course_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($course['course_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="form-label">Teacher</label>

            <select name="teacher_id" class="form-select mb-3" required>
                <?php foreach ($teachers as $teacher): ?>
                    <option
                        value="<?= $teacher['teacher_id'] ?>"
                        <?= $teacher['teacher_id'] == $item['teacher_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($teacher['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary">
                Update Assignment
            </button>

            <a href="index.php" class="btn btn-secondary">
                Back
            </a>

        </form>

    </div>
</div>

<?php include '../includes/footer.php'; ?>