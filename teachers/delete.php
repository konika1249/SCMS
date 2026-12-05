<?php
require '../includes/auth.php';
require '../config/db.php';

require_role(['admin']);

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Invalid teacher ID.");
}

try {
    $stmt = $pdo->prepare("
        SELECT user_id FROM teachers WHERE teacher_id = ?
    ");
    $stmt->execute([$id]);

    $teacher = $stmt->fetch();

    if (!$teacher) {
        die("Teacher not found.");
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        DELETE FROM teachers WHERE teacher_id = ?
    ");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("
        DELETE FROM users WHERE user_id = ?
    ");
    $stmt->execute([$teacher['user_id']]);

    $pdo->commit();

    header("Location: index.php");
    exit;

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("This teacher cannot be deleted because related records exist.");
}