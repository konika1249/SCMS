<?php
require '../includes/auth.php';
require '../config/db.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT * FROM enrollments
    WHERE enrollment_id = ?
");
$stmt->execute([$id]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    die("Enrollment not found.");
}

$students = $pdo->query("
    SELECT students.student_id, users.username
    FROM students
    JOIN users ON students.user_id = users.user_id
")->fetchAll();

$sectionCourses = $pdo->query("
    SELECT section_courses.section_course_id,
           courses.course_name,
           sections.section_name
    FROM section_courses
    JOIN courses ON section_courses.course_id = courses.course_id
    JOIN sections ON section_courses.section_id = sections.section_id
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int) $_POST['student_id'];
    $section_course_id = (int) $_POST['section_course_id'];
    $grade = $_POST['grade'] !== '' ? $_POST['grade'] : null;

    $stmt = $pdo->prepare("
        UPDATE enrollments
        SET student_id = ?, section_course_id = ?, grade = ?
        WHERE enrollment_id = ?
    ");

    $stmt->execute([
        $student_id,
        $section_course_id,
        $grade,
        $id
    ]);

    header("Location: index.php");
    exit;
}

include '../includes/header.php';
?>

<div class="container mt-4">
    <h2>Edit Enrollment</h2>

    <form method="POST">

        <div class="mb-3">
            <label>Student</label>
            <select name="student_id" class="form-control" required>
                <?php foreach ($students as $student): ?>
                    <option value="<?= $student['student_id'] ?>"
                        <?= $student['student_id'] == $enrollment['student_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($student['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Course and Section</label>
            <select name="section_course_id" class="form-control" required>
                <?php foreach ($sectionCourses as $sc): ?>
                    <option value="<?= $sc['section_course_id'] ?>"
                        <?= $sc['section_course_id'] == $enrollment['section_course_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($sc['course_name']) ?> -
                        <?= htmlspecialchars($sc['section_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label>Grade</label>
            <input type="text" name="grade"
                   class="form-control"
                   value="<?= htmlspecialchars($enrollment['grade'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-primary">Update Enrollment</button>
        <a href="index.php" class="btn btn-secondary">Back</a>

    </form>
</div>

<?php include '../includes/footer.php'; ?>