<?php
require '../includes/auth.php';
require '../config/db.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);

try {
    $stmt = $pdo->prepare("
        DELETE FROM enrollments
        WHERE enrollment_id = ?
    ");

    $stmt->execute([$id]);

    header("Location: index.php");
    exit;

} catch (PDOException $e) {
    die("Failed to delete the enrollment. Please try again.");
}
?>