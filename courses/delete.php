<?php
require '../includes/auth.php';
require '../config/db.php';
require_role(['admin']);

try {
    $pdo->prepare("DELETE FROM courses WHERE course_id=?")->execute([(int)$_GET['id']]);
} catch (PDOException $e) {
    die("This course is being used in other tables, so it cannot be deleted.");
}
header("Location: index.php");