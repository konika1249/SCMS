<?php
require '../includes/auth.php';
require '../config/db.php';
require_role(['admin']);

$id = (int)$_GET['id'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $pdo->prepare("UPDATE courses SET course_name=?, credits=? WHERE course_id=?")
        ->execute([trim($_POST['course_name']), (int)$_POST['credits'], $id]);
    header("Location: index.php"); exit;
}
$stmt = $pdo->prepare("SELECT * FROM courses WHERE course_id=?");
$stmt->execute([$id]);
$c = $stmt->fetch();
include '../includes/header.php';
?>
<h3>Edit Course</h3>
<form method="post" class="col-md-5">
  <input class="form-control mb-2" name="course_name" value="<?= htmlspecialchars($c['course_name']) ?>" required>
  <input class="form-control mb-2" type="number" name="credits" value="<?= $c['credits'] ?>" required>
  <button class="btn btn-warning">Update</button>
</form>
<?php include '../includes/footer.php'; ?>