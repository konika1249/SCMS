<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Student Course Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-primary px-3">
  <a class="navbar-brand" href="/scms/dashboard.php">SCMS</a>
  <?php if (isset($_SESSION['user_id'])): ?>
    <span class="text-white">
      <?= htmlspecialchars($_SESSION['username']) ?> (<?= $_SESSION['role'] ?>)
      <a class="btn btn-sm btn-light ms-3" href="/scms/logout.php">Logout</a>
    </span>
  <?php endif; ?>
</nav>
<div class="container mt-4">