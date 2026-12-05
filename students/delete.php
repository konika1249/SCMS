<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid student ID.");
}

try {
    $stmt = $pdo->prepare("
        SELECT user_id FROM students WHERE student_id = ?
    ");
    $stmt->execute([$id]);

    $student = $stmt->fetch();

    if (!$student) {
        die("Student not found.");
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        DELETE FROM students WHERE student_id = ?
    ");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("
        DELETE FROM users WHERE user_id = ?
    ");
    $stmt->execute([$student['user_id']]);

    $pdo->commit();

    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("This student cannot be deleted because related records exist.");
}