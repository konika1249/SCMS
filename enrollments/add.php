<?php
require '../includes/auth.php';
require '../config/db.php';

require_login();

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
        INSERT INTO enrollments
        (student_id, section_course_id, enrollment_date, grade)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $student_id,
        $section_course_id,
        date('Y-m-d'),
        $grade
    ]);

    header("Location: index.php");
    exit;
}

include '../includes/header.php';
?>

<div class="container mt-4">
    <h2>Add New Enrollment</h2>

    <form method="POST">

        <div class="mb-3">
            <label>Student</label>
            <select name="student_id" class="form-control" required>
                <option value="">Select Student</option>

                <?php foreach ($students as $student): ?>
                    <option value="<?= $student['student_id'] ?>">
                        <?= htmlspecialchars($student['username']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="mb-3">
            <label>Course and Section</label>
            <select name="section_course_id" class="form-control" required>
                <option value="">Select Course</option>

                <?php foreach ($sectionCourses as $sc): ?>
                    <option value="<?= $sc['section_course_id'] ?>">
                        <?= htmlspecialchars($sc['course_name']) ?>
                        -
                        <?= htmlspecialchars($sc['section_name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="mb-3">
            <label>Grade (Optional)</label>
            <input type="text" name="grade" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">
            Add Enrollment
        </button>

        <a href="index.php" class="btn btn-secondary">Back</a>

    </form>
</div>

<?php include '../includes/footer.php'; ?>