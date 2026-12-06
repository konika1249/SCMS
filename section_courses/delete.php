<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid assignment ID.");
}

try {
    $stmt = $pdo->prepare("
        DELETE FROM section_courses
        WHERE section_course_id = ?
    ");

    $stmt->execute([$id]);

    header("Location: index.php");
    exit;

} catch (PDOException $e) {
    die("This assignment cannot be deleted because students are enrolled in it.");
}