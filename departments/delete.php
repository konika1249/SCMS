<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid department ID.");
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM departments WHERE department_id = ?"
    );

    $stmt->execute([$id]);

    header("Location: index.php");
    exit;

} catch (PDOException $e) {
    die("This department cannot be deleted because it is being used by another record.");
}