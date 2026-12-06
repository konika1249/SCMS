<?php
require '../includes/auth.php';
require '../config/db.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pdo->prepare("INSERT INTO courses (course_name, credits) VALUES (?,?)")
        ->execute([trim($_POST['course_name']), (int)$_POST['credits']]);
    header("Location: index.php"); exit;
}
include '../includes/header.php';
?>
<h3>Add Course</h3>
<form method="post" class="col-md-5">
  <input class="form-control mb-2" name="course_name" placeholder="Course name" required>
  <input class="form-control mb-2" type="number" name="credits" placeholder="Credits" required>
  <button class="btn btn-success">Save</button>
</form>
<?php include '../includes/footer.php'; ?>