<?php
require 'includes/auth.php';
require 'config/db.php';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    if (!in_array($role, ['student', 'teacher'])) { $role = 'student'; }

    $check = $pdo->prepare("SELECT user_id FROM users WHERE username=? OR email=?");
    $check->execute([$username, $email]);

    if ($check->fetch()) {
        $error = "Username or email already exists";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username,email,password_hash,role) VALUES (?,?,?,?)");
        $stmt->execute([$username, $email, $hash, $role]);
        header("Location: login.php");
        exit;
    }
}
include 'includes/header.php';
?>
<h3>Register</h3>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
<form method="post" class="col-md-5">
  <input class="form-control mb-2" name="username" placeholder="Username" required>
  <input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
  <input class="form-control mb-2" type="password" name="password" placeholder="Password" required minlength="6">
  <select class="form-select mb-2" name="role">
    <option value="student">Student</option>
    <option value="teacher">Teacher</option>
  </select>
  <button class="btn btn-primary">Register</button>
  <a href="login.php">Login</a>
</form>
<?php include 'includes/footer.php'; ?>



































